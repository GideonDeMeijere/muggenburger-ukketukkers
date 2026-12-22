<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/stoet.php';

http_response_code(404);
header('Status: 404 Not Found'); // LiteSpeed geeft bij ErrorDocument anders soms 200

// Tijdens onderhoud: een 404 in de stijl van de onderhoudspagina
if (maintenance_on() && !visitor_is_admin()) {
    onderhoud_404();
}
$wagen = pech_svg();

page_header('Pagina niet gevonden', '', 'Deze pagina bestaat niet (meer). Ga terug naar de voorpagina of bekijk het programma.');
?>
<section class="pech">
    <div class="pech-tekst">
        <p class="pech-code" aria-hidden="true">404</p>
        <h1>Pech onderweg! Deze pagina is uit de polonaise geraakt.</h1>
        <p>De wagen ligt even uit elkaar en de pagina die je zocht is nergens te vinden. Misschien is hij verhuisd, of zat er een tikfout in het adres. Wij sleutelen alles weer in elkaar. Hos jij alvast verder:</p>
        <p class="pech-knoppen">
            <a class="btn btn-red" href="<?= e(url('index.php')) ?>">Naar de voorpagina</a>
            <a class="btn" href="<?= e(url('planning.php')) ?>">Bekijk het programma</a>
        </p>
    </div>
    <div class="pech-plaat"><?= $wagen ?></div>
</section>
<?php page_footer();
