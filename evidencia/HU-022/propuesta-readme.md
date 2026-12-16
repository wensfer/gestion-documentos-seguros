Propuesta (no aplicada): agregar en la sección de seguridad del README.md esta línea:

- **Sesiones:** al cambiar la propia contraseña (en Perfil) se cierran las demás sesiones y se conserva la actual. El botón "Cerrar todas las sesiones" (`POST /api/logout/todas`) cierra todas, incluida la actual (HU-022, ASVS 3.3.3).