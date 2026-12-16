// ESLint (SAST del frontend): reglas recomendadas de JS y Vue + reglas de seguridad.
import js from '@eslint/js'
import globals from 'globals'
import pluginVue from 'eslint-plugin-vue'
import security from 'eslint-plugin-security'
import noUnsanitized from 'eslint-plugin-no-unsanitized'

export default [
  { ignores: ['dist/**', '.quasar/**', 'node_modules/**', 'src-*/**', 'public/**', 'tools/**'] },
  js.configs.recommended,
  ...pluginVue.configs['flat/essential'],
  security.configs.recommended,
  noUnsanitized.configs.recommended,
  {
    languageOptions: {
      ecmaVersion: 'latest',
      sourceType: 'module',
      globals: { ...globals.browser, ...globals.node },
    },
    rules: {
      // v-html puede inyectar HTML: prohibido (XSS, OWASP A05 Injection).
      'vue/no-v-html': 'error',
      'no-eval': 'error',
      'no-implied-eval': 'error',
      'no-new-func': 'error',
      'vue/multi-word-component-names': 'off',
    },
  },
]
