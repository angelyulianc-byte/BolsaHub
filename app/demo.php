<?php
declare(strict_types=1);

/**
 * Datos de demostración: 6 cuentas ficticias (marcadas "demo", sin contraseña utilizable)
 * y publicaciones educativas genéricas. Se ejecuta solo con el usuario administrador.
 */
function cargarDemo(PDO $admin): bool
{
    $hay = $admin->query('SELECT 1 FROM usuarios WHERE demo = TRUE LIMIT 1')->fetchColumn();
    if ($hay) return false;

    $usuarios = [
        ['Valentina Ríos', 'valen_inversiones', '#ff3d81', 'Educación financiera para empezar sin miedo. Cuenta de demostración.', 'Bogotá, Colombia'],
        ['Carlos Mendoza', 'carlosbolsa', '#2f7bff', 'ETFs, largo plazo y paciencia. Cuenta de demostración.', 'Medellín, Colombia'],
        ['Lucía Torres', 'lucia_cripto', '#7c4dff', 'Cripto con cabeza fría. Cuenta de demostración.', 'Cúcuta, Colombia'],
        ['Mateo Vargas', 'mateo_dividendos', '#00b87a', 'Dividendos y flujo de caja. Cuenta de demostración.', 'Cali, Colombia'],
        ['Sofía Cárdenas', 'sofia_etf', '#ff7a1a', 'Gestión del riesgo primero. Cuenta de demostración.', 'Bucaramanga, Colombia'],
        ['Andrés Pardo', 'andres_macro', '#00b8d9', 'Macroeconomía y mercados globales. Cuenta de demostración.', 'Barranquilla, Colombia'],
    ];
    $ids = [];
    $admin->beginTransaction();
    try {
        $iu = $admin->prepare(
            'INSERT INTO usuarios (nombre, usuario, correo, contrasena_hash, bio, ubicacion, color_avatar, demo, activo)
             VALUES (:n, :u, :c, :h, :b, :l, :col, TRUE, TRUE) RETURNING id'
        );
        $ip = $admin->prepare('INSERT INTO preferencias (usuario_id, acento) VALUES (:id, :a)');
        foreach ($usuarios as [$nombre, $handle, $color, $bio, $ubic]) {
            $iu->execute([
                ':n' => $nombre, ':u' => $handle, ':c' => $handle . '@demo.bolsahub.invalid',
                ':h' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), // nadie conoce esta clave
                ':b' => $bio, ':l' => $ubic, ':col' => $color,
            ]);
            $id = (int)$iu->fetchColumn();
            $ids[$handle] = $id;
            $ip->execute([':id' => $id, ':a' => $color]);
        }

        // [autor, texto, sentimiento, minutos atrás, id de padre (índice 1-based) o null]
        $posts = [
            ['andres_macro', 'Aviso: todo lo que se publica aquí son opiniones personales, no recomendaciones de inversión. Investiga y decide con tu propio criterio. #educacionfinanciera', 'neutral', 600, null],
            ['valen_inversiones', 'Regla de oro del principiante: no inviertas dinero que vas a necesitar el próximo mes. El mercado premia la paciencia. $SPY #educacionfinanciera', 'neutral', 480, null],
            ['carlosbolsa', 'Los ETFs indexados siguen siendo una forma simple de diversificar con costos bajos. ¿Qué opinan de combinar $VOO con renta fija? #etf', 'neutral', 400, null],
            ['lucia_cripto', 'Bitcoin vuelve a ser tema de conversación. Yo prefiero promediar compras (DCA) que tratar de adivinar el momento exacto. $BTC #cripto', 'alcista', 300, null],
            ['mateo_dividendos', 'Revisando empresas que pagan dividendos de forma constante: lo importante no es solo el rendimiento, sino que el flujo de caja lo respalde. #dividendos', 'neutral', 240, null],
            ['sofia_etf', 'Ojo con el apalancamiento: amplifica ganancias, pero también pérdidas. Si no lo entiendes del todo, mejor no usarlo. #riesgo', 'bajista', 180, null],
            ['andres_macro', 'Las decisiones de tasas de los bancos centrales afectan bonos, acciones y monedas emergentes como el peso colombiano. Vale la pena seguirlas. #macro $USD', 'neutral', 120, null],
            ['lucia_cripto', 'Ethereum tiene un ecosistema enorme, pero la competencia entre redes es real. Diversificar entre proyectos también es gestionar riesgo. $ETH #cripto', 'neutral', 75, null],
            ['valen_inversiones', 'Tip: antes de invertir, arma un fondo de emergencia de 3 a 6 meses de gastos. Primero la base, después el riesgo. #educacionfinanciera', 'alcista', 45, null],
            ['carlosbolsa', 'Nadie acierta siempre el mínimo ni el máximo. Estrategia clara + disciplina > intuición. $AAPL $MSFT #largoplazo', 'neutral', 20, null],
            ['carlosbolsa', 'El DCA reduce la ansiedad de elegir el momento. Estoy de acuerdo con @lucia_cripto.', 'neutral', 280, 4],
            ['sofia_etf', 'Eso sí: define cuánto estás dispuesto a perder antes de empezar.', 'neutral', 260, 4],
            ['mateo_dividendos', 'Con renta fija baja la volatilidad, depende de tu horizonte.', 'neutral', 380, 3],
        ];
        $ins = $admin->prepare(
            "INSERT INTO publicaciones (usuario_id, padre_id, contenido, sentimiento, creado_en)
             VALUES (:u, :p, :c, :s, now() - (:m * interval '1 minute')) RETURNING id"
        );
        $et = $admin->prepare('INSERT INTO etiquetas (publicacion_id, etiqueta) VALUES (:p, :e) ON CONFLICT DO NOTHING');
        $postIds = [];
        foreach ($posts as $i => [$autor, $texto, $sent, $min, $padreIdx]) {
            $ins->bindValue(':u', $ids[$autor], PDO::PARAM_INT);
            $ins->bindValue(':p', $padreIdx === null ? null : $postIds[$padreIdx], $padreIdx === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $ins->bindValue(':c', $texto);
            $ins->bindValue(':s', $sent);
            $ins->bindValue(':m', $min, PDO::PARAM_INT);
            $ins->execute();
            $pid = (int)$ins->fetchColumn();
            $postIds[$i + 1] = $pid;
            foreach (extraerEtiquetas($texto) as $e) $et->execute([':p' => $pid, ':e' => $e]);
        }

        $lk = $admin->prepare('INSERT INTO me_gusta (usuario_id, publicacion_id) VALUES (:u, :p) ON CONFLICT DO NOTHING');
        $handles = array_keys($ids);
        foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9, 10] as $n) {
            foreach ($handles as $k => $h) {
                if (($n + $k) % 3 !== 0) $lk->execute([':u' => $ids[$h], ':p' => $postIds[$n]]);
            }
        }
        $sg = $admin->prepare('INSERT INTO seguidores (seguidor_id, seguido_id) VALUES (:a, :b) ON CONFLICT DO NOTHING');
        foreach ($handles as $a) {
            foreach ($handles as $b) {
                if ($a !== $b) $sg->execute([':a' => $ids[$a], ':b' => $ids[$b]]);
            }
        }
        $admin->commit();
    } catch (Throwable $e) {
        if ($admin->inTransaction()) $admin->rollBack();
        throw $e;
    }
    return true;
}
