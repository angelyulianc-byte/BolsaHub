-- BolsaHub | Esquema de la base de datos (se puede ejecutar varias veces sin romper nada).
-- Lo ejecuta automaticamente instalar_windows.bat. No guarda contrasenas en texto: solo hashes.

CREATE TABLE IF NOT EXISTS usuarios (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL,
    usuario VARCHAR(20) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    contrasena_hash VARCHAR(255) NOT NULL,
    bio VARCHAR(160) NOT NULL DEFAULT '',
    ubicacion VARCHAR(40) NOT NULL DEFAULT '',
    color_avatar VARCHAR(7) NOT NULL DEFAULT '#7c4dff',
    rol VARCHAR(15) NOT NULL DEFAULT 'usuario',
    demo BOOLEAN NOT NULL DEFAULT FALSE,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT ck_usuarios_usuario CHECK (usuario ~ '^[a-z0-9_]{3,20}$'),
    CONSTRAINT ck_usuarios_rol CHECK (rol IN ('usuario','moderador','admin')),
    CONSTRAINT ck_usuarios_color CHECK (color_avatar ~ '^#[0-9a-fA-F]{6}$'),
    CONSTRAINT ck_usuarios_nombre CHECK (btrim(nombre) <> '')
);
CREATE UNIQUE INDEX IF NOT EXISTS uq_usuarios_usuario ON usuarios (lower(usuario));
CREATE UNIQUE INDEX IF NOT EXISTS uq_usuarios_correo ON usuarios (lower(correo));

CREATE TABLE IF NOT EXISTS preferencias (
    usuario_id BIGINT PRIMARY KEY REFERENCES usuarios (id) ON DELETE CASCADE,
    tema VARCHAR(10) NOT NULL DEFAULT 'sistema',
    tamano SMALLINT NOT NULL DEFAULT 16,
    acento VARCHAR(7) NOT NULL DEFAULT '#7c4dff',
    fuente VARCHAR(10) NOT NULL DEFAULT 'moderna',
    animaciones BOOLEAN NOT NULL DEFAULT TRUE,
    compacto BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT ck_pref_tema CHECK (tema IN ('claro','oscuro','sistema')),
    CONSTRAINT ck_pref_tamano CHECK (tamano BETWEEN 13 AND 22),
    CONSTRAINT ck_pref_acento CHECK (acento ~ '^#[0-9a-fA-F]{6}$'),
    CONSTRAINT ck_pref_fuente CHECK (fuente IN ('moderna','clasica','mono'))
);

CREATE TABLE IF NOT EXISTS publicaciones (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    usuario_id BIGINT NOT NULL REFERENCES usuarios (id),
    padre_id BIGINT REFERENCES publicaciones (id),
    contenido VARCHAR(500) NOT NULL,
    sentimiento VARCHAR(10) NOT NULL DEFAULT 'neutral',
    eliminado BOOLEAN NOT NULL DEFAULT FALSE,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT ck_pub_contenido CHECK (btrim(contenido) <> ''),
    CONSTRAINT ck_pub_sentimiento CHECK (sentimiento IN ('alcista','bajista','neutral'))
);
CREATE INDEX IF NOT EXISTS idx_pub_usuario ON publicaciones (usuario_id, id DESC);
CREATE INDEX IF NOT EXISTS idx_pub_padre ON publicaciones (padre_id);
CREATE INDEX IF NOT EXISTS idx_pub_fecha ON publicaciones (creado_en DESC);

CREATE TABLE IF NOT EXISTS etiquetas (
    publicacion_id BIGINT NOT NULL REFERENCES publicaciones (id),
    etiqueta VARCHAR(31) NOT NULL,
    PRIMARY KEY (publicacion_id, etiqueta)
);
CREATE INDEX IF NOT EXISTS idx_etiquetas_valor ON etiquetas (etiqueta);

CREATE TABLE IF NOT EXISTS me_gusta (
    usuario_id BIGINT NOT NULL REFERENCES usuarios (id),
    publicacion_id BIGINT NOT NULL REFERENCES publicaciones (id),
    creado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (usuario_id, publicacion_id)
);
CREATE INDEX IF NOT EXISTS idx_gusta_pub ON me_gusta (publicacion_id);

CREATE TABLE IF NOT EXISTS seguidores (
    seguidor_id BIGINT NOT NULL REFERENCES usuarios (id),
    seguido_id BIGINT NOT NULL REFERENCES usuarios (id),
    creado_en TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (seguidor_id, seguido_id),
    CONSTRAINT ck_no_autoseguir CHECK (seguidor_id <> seguido_id)
);
CREATE INDEX IF NOT EXISTS idx_seguidores_seguido ON seguidores (seguido_id);

-- Cache de noticias (RSS) y de precios, para no consultar internet en cada visita.
CREATE TABLE IF NOT EXISTS noticias_cache (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    categoria VARCHAR(15) NOT NULL,
    titulo VARCHAR(300) NOT NULL,
    enlace TEXT NOT NULL,
    fuente VARCHAR(100) NOT NULL DEFAULT '',
    publicada_en TIMESTAMPTZ NOT NULL,
    obtenido_en TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (categoria, enlace)
);
CREATE INDEX IF NOT EXISTS idx_noticias_cat ON noticias_cache (categoria, publicada_en DESC);

CREATE TABLE IF NOT EXISTS mercado_cache (
    clave VARCHAR(20) PRIMARY KEY,
    datos TEXT NOT NULL,
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Control de intentos de inicio de sesion (proteccion contra fuerza bruta).
CREATE TABLE IF NOT EXISTS intentos_login (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    clave VARCHAR(150) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS idx_intentos_clave ON intentos_login (clave, creado_en);
CREATE INDEX IF NOT EXISTS idx_intentos_ip ON intentos_login (ip, creado_en);
