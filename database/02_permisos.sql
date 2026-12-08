-- BolsaHub | Permisos minimos para el usuario que usa la pagina web (bolsahub_app).
-- La web NUNCA se conecta como administrador. Lo ejecuta instalar_windows.bat.

GRANT CONNECT ON DATABASE bolsahub TO bolsahub_app;
GRANT USAGE ON SCHEMA public TO bolsahub_app;

GRANT SELECT ON ALL TABLES IN SCHEMA public TO bolsahub_app;

GRANT INSERT ON usuarios, preferencias, publicaciones, etiquetas, me_gusta, seguidores,
               noticias_cache, mercado_cache, intentos_login TO bolsahub_app;

-- Solo estas columnas del usuario se pueden modificar desde la web.
GRANT UPDATE (nombre, bio, ubicacion, color_avatar, contrasena_hash) ON usuarios TO bolsahub_app;
GRANT UPDATE ON preferencias TO bolsahub_app;
-- Las publicaciones no se borran: solo se marcan como eliminadas.
GRANT UPDATE (eliminado) ON publicaciones TO bolsahub_app;
GRANT UPDATE ON noticias_cache, mercado_cache TO bolsahub_app;

-- DELETE solo en tablas "de ida y vuelta" (like/seguir) y caches temporales.
GRANT DELETE ON me_gusta, seguidores, noticias_cache, intentos_login TO bolsahub_app;
