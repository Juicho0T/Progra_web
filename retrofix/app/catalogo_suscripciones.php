<?php
// Planes de suscripción de demostración (catálogo v2). Precios en centavos de MXN, ilustrativos:
// no son ofertas oficiales ni activan cuentas reales. Lo usan app/install.php y la generación
// de actualizacion-suscripciones.sql.
$demo = ' Plan de demostración: la entrega es simulada y no activa una cuenta real.';
return [
    ['Xbox','Game Pass Ultimate','1 mes',29900,'Catálogo de juegos para consola y PC, multijugador en línea y juegos el día de su lanzamiento.'.$demo],
    ['PlayStation','PlayStation Plus Premium','1 mes',24900,'Multijugador en línea, catálogo de juegos y clásicos de generaciones anteriores.'.$demo],
    ['Nintendo','Nintendo Switch Online','12 meses',39900,'Juego en línea, respaldo en la nube y biblioteca de juegos clásicos.'.$demo],
    ['EA Play','EA Play','1 mes',8900,'Biblioteca de juegos de EA y pruebas anticipadas de nuevos lanzamientos.'.$demo],
    ['Ubisoft+','Ubisoft+ Classics','1 mes',12900,'Colección de juegos clásicos de Ubisoft.'.$demo],
    ['Discord','Discord Nitro','1 mes',17900,'Emojis personalizados, transmisiones en alta calidad y mejoras para tus servidores.'.$demo],
    ['Spotify','Spotify Premium Individual','1 mes',12900,'Música sin anuncios, descargas para escuchar sin conexión y saltos ilimitados.'.$demo],
    ['Spotify','Spotify Premium Familiar','1 mes',19900,'Hasta seis cuentas Premium para quienes viven contigo.'.$demo],
    ['Apple Music','Apple Music Individual','1 mes',12900,'Catálogo de música sin anuncios con letras y audio espacial.'.$demo],
    ['Deezer','Deezer Premium','1 mes',11500,'Música sin anuncios y descargas sin conexión.'.$demo],
    ['YouTube','YouTube Premium','1 mes',13900,'Videos sin anuncios, reproducción en segundo plano y YouTube Music incluido.'.$demo],
    ['Netflix','Netflix Estándar','1 mes',24900,'Series y películas en alta definición en dos pantallas a la vez.'.$demo],
    ['Disney+','Disney+ Estándar','1 mes',17900,'Películas y series de Disney, Pixar, Marvel, Star Wars y más.'.$demo],
    ['Prime Video','Prime Video','1 mes',9900,'Películas, series y producciones originales.'.$demo],
    ['Max','Max Básico','1 mes',14900,'Series, películas y estrenos de estudio.'.$demo],
    ['Crunchyroll','Crunchyroll Fan','1 mes',9900,'Anime sin anuncios y estrenos poco después de Japón.'.$demo],
    ['Microsoft 365','Microsoft 365 Personal','12 meses',139900,'Word, Excel, PowerPoint y Outlook (Office) más 1 TB en OneDrive para una persona.'.$demo],
    ['Microsoft 365','Microsoft 365 Familia','12 meses',179900,'Office y 1 TB en OneDrive para cada una de hasta seis personas.'.$demo],
    ['Duolingo','Duolingo Super','12 meses',109900,'Aprende idiomas sin anuncios y con vidas ilimitadas.'.$demo],
];
