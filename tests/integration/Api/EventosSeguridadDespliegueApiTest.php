<?php

namespace Tests\Integration\Api;

use App\Http\Controllers\Api\AuthController;
use App\Models\EventoSeguridad;
use App\Providers\AppServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Testing\TestResponse;

/** HU-020 · IP real detrás del proxy, límite por IP y retención (SEC-HU-020-1 y SEC-HU-020-2). */
class EventosSeguridadDespliegueApiTest extends ApiTestCase
{
    private const PROXY = '172.18.0.5';

    private const CLIENTE = '203.0.113.7';

    /** Vuelve a arrancar el proveedor con el valor que tendría TRUSTED_PROXIES en el despliegue. */
    private function confiarEn(string $proxies): void
    {
        config(['seguridad.proxies_confianza' => $proxies]);
        (new AppServiceProvider($this->app))->boot();
    }

    /** @param array<string, string> $cabeceras */
    private function loginDesde(string $origen, array $cabeceras = [], string $correo = 'nadie@aseguradora.com'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $origen])
            ->postJson('/api/login', ['email' => $correo, 'password' => 'Equivocada99'], $cabeceras);
    }

    /** RN-02, CA-01: nginx agrega la IP real al final; lo que anteponga el cliente no cuenta. */
    public function test_desde_un_proxy_de_confianza_se_guarda_la_ip_del_cliente(): void
    {
        foreach (['*', self::PROXY, '10.9.9.9, '.self::PROXY] as $i => $proxies) {
            $this->confiarEn($proxies);
            $correo = "nadie{$i}@aseguradora.com"; // 5 fallos del mismo correo activarían el bloqueo (HU-012).

            $this->loginDesde(self::PROXY, ['X-Forwarded-For' => self::CLIENTE], $correo)->assertStatus(422);
            $this->loginDesde(self::PROXY, ['X-Forwarded-For' => '198.51.100.99, '.self::CLIENTE], $correo)->assertStatus(422);
        }

        $this->assertSame(array_fill(0, 6, self::CLIENTE), EventoSeguridad::query()->pluck('ip')->all());
    }

    /** RN-02: sin proxy configurado (por defecto) o desde otro origen, la cabecera se ignora. */
    public function test_desde_un_origen_no_confiable_se_ignora_la_cabecera(): void
    {
        $this->loginDesde(self::PROXY, ['X-Forwarded-For' => self::CLIENTE])->assertStatus(422);
        $this->confiarEn(self::PROXY);
        $this->loginDesde('172.18.0.99', ['X-Forwarded-For' => self::CLIENTE])->assertStatus(422);

        $this->assertSame([self::PROXY, '172.18.0.99'], EventoSeguridad::query()->orderBy('id')->pluck('ip')->all());
    }

    /** CA-04: la IP del acceso denegado también es la del cliente. */
    public function test_el_acceso_denegado_guarda_la_ip_del_cliente(): void
    {
        $this->confiarEn('*');

        $this->como($this->ana)->withServerVariables(['REMOTE_ADDR' => self::PROXY])
            ->getJson('/api/usuarios', ['X-Forwarded-For' => self::CLIENTE])->assertForbidden();

        $this->assertSame(self::CLIENTE, EventoSeguridad::query()->sole()->ip);
    }

    /** Solo se confía en X-Forwarded-For y -Proto: nginx no reescribe X-Forwarded-Host. */
    public function test_el_proxy_de_confianza_no_permite_cambiar_el_host(): void
    {
        $this->confiarEn('*');

        $this->loginDesde(self::PROXY, ['X-Forwarded-Host' => 'malicioso.example'])->assertStatus(422);

        $this->assertNotSame('malicioso.example', $this->app['request']->getHost());
    }

    /** SEC-HU-020-2: cambiar de correo no evita el límite, que es por cliente y no por proxy. */
    public function test_el_inicio_de_sesion_tiene_un_limite_por_ip(): void
    {
        $this->confiarEn('*');
        $desde = fn (string $ip, int $i) => $this->loginDesde(self::PROXY, ['X-Forwarded-For' => $ip], "correo{$i}@aseguradora.com");

        for ($i = 0; $i < AuthController::MAX_PETICIONES_IP; $i++) {
            $desde(self::CLIENTE, $i)->assertStatus(422);
        }
        $desde(self::CLIENTE, 100)->assertStatus(429)
            ->assertJsonPath('codigo', 'LIMITE_PETICIONES')
            ->assertHeader('Retry-After');
        $this->assertDatabaseCount('eventos_seguridad', AuthController::MAX_PETICIONES_IP);

        $desde('203.0.113.8', 101)->assertStatus(422);
        $this->travel(61)->seconds();
        $desde(self::CLIENTE, 102)->assertStatus(422);
    }

    /** SEC-HU-020-2: la retención borra solo lo vencido y un valor erróneo no vacía el registro. */
    public function test_la_depuracion_borra_solo_los_eventos_que_superan_la_retencion(): void
    {
        foreach ([366, 364, 29] as $dias) {
            $evento = new EventoSeguridad(['tipo' => EventoSeguridad::LOGIN_FALLIDO, 'metodo' => 'POST', 'ruta' => "hace-{$dias}"]);
            $evento->created_at = now()->subDays($dias);
            $evento->save();
        }
        $depurar = fn () => $this->artisan('model:prune', ['--model' => [EventoSeguridad::class]])->assertSuccessful()->run();

        $depurar();
        $this->assertSame(['hace-364', 'hace-29'], EventoSeguridad::query()->orderBy('id')->pluck('ruta')->all());

        config(['seguridad.eventos_retencion_dias' => 0]);
        $depurar();
        $this->assertSame(['hace-29'], EventoSeguridad::query()->pluck('ruta')->all());
    }

    public function test_la_depuracion_esta_programada_a_diario(): void
    {
        $tareas = collect($this->app->make(Schedule::class)->events())
            ->filter(fn ($tarea) => str_contains((string) $tarea->command, 'model:prune')
                && str_contains((string) $tarea->command, 'EventoSeguridad'));

        $this->assertCount(1, $tareas);
        $this->assertSame('0 2 * * *', $tareas->first()->expression);
    }
}
