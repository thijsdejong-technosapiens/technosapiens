<?php
/**
 * One-off: replace Privacybeleid classic boilerplate with section-content.
 * Run: wp --path=public eval-file public/shell/seed-privacybeleid.php
 */

if (!defined('ABSPATH')) {
    exit(1);
}

$pageId = (int) get_option('wp_page_for_privacy_policy');
if ($pageId < 1) {
    $pageId = 3;
}

$page = get_post($pageId);
if (!$page || $page->post_type !== 'page') {
    WP_CLI::error('Privacy page not found.');
}

$policyHtml = <<<'HTML'
<p><em>Dit is een werktekst. Het is geen juridisch advies. We kunnen dit document bijwerken als onze verwerkingen of de wetgeving wijzigen.</em></p>

<p>Techno Sapiens hecht aan een zorgvuldige omgang met persoonsgegevens. In dit privacybeleid leggen we uit welke gegevens we via <a href="https://technosapiens.nl/">technosapiens.nl</a> verwerken, waarom we dat doen, en welke rechten je hebt.</p>

<h3>1. Verwerkingsverantwoordelijke</h3>
<p>Verwerkingsverantwoordelijke voor deze website is:</p>
<p>
Techno Sapiens<br>
Burgemeester Mollaan 12<br>
5582 CK Aalst-Waalre<br>
Nederland<br>
E-mail: <a href="mailto:hallo@technosapiens.nl">hallo@technosapiens.nl</a><br>
Telefoon: <a href="tel:+31620932947">+31 (0)6 2093 2947</a>
</p>

<h3>2. Welke gegevens verwerken we?</h3>
<p>Afhankelijk van hoe je de site gebruikt, kunnen we de volgende categorieën verwerken:</p>
<ul>
<li><strong>Contact- en chataanvragen</strong> — bijvoorbeeld je naam, e-mailadres, telefoonnummer (als je dat deelt) en de inhoud van je bericht of hulpvraag.</li>
<li><strong>Technische gegevens</strong> — zoals IP-adres, browsertype en vergelijkbare server- of formulierlogs, voor beveiliging, foutopsporing en spampreventie.</li>
<li><strong>Gebruiksgegevens van de website</strong> — noodzakelijke technische gegevens om de site te laten werken (sessies, beveiliging, prestaties), plus gegevens over hoe je de site gebruikt (bijvoorbeeld paginaweergaven en interacties) via meettools.</li>
</ul>
<p>We vragen niet om bijzondere persoonsgegevens via het contactformulier. Deel die liever niet in je bericht.</p>

<h3>3. Contactformulier en chat</h3>
<p>Op de contactpagina kun je een bericht sturen via ons chatformulier. Dat is een interface op hetzelfde contactformulier. Je inzending wordt:</p>
<ul>
<li>opgeslagen in onze WordPress-omgeving (formulierinzendingen); en</li>
<li>per e-mail doorgestuurd naar ons, zodat we je kunnen beantwoorden.</li>
</ul>
<p>We gebruiken die gegevens om je vraag of kennismakingsverzoek te behandelen, om contact met je op te nemen en om onze dienstverlening te verbeteren waar dat nodig is. Grondslag: gerechtvaardigd belang en/of het nemen van stappen op jouw verzoek vóór een mogelijke overeenkomst.</p>
<p>We verkopen je gegevens niet en gebruiken contactinzendingen niet voor een nieuwsbrief of marketinglijst.</p>

<h3>4. Spraakdictatie (optioneel)</h3>
<p>Als je in de chat spraakdictatie gebruikt, verwerkt je browser de audio via de spraakdienst van die browser (vaak van de browserleverancier). Die verwerking gebeurt buiten onze eigen servers. Gebruik spraakdictatie alleen als je dat acceptabel vindt, of typ je bericht.</p>

<h3>5. Bewaartermijn</h3>
<p>Contactinzendingen bewaren we in beginsel tot <strong>12 maanden na afhandeling</strong>, tenzij een langere bewaring nodig is (bijvoorbeeld bij een lopende offerte of wettelijke verplichting). Daarna wissen of anonimiseren we de gegevens. Technische logs bewaren we zo kort als redelijk is voor beveiliging en beheer.</p>

<h3>6. Cookies en tracking</h3>
<p>We gebruiken cookies en vergelijkbare technieken die nodig zijn om de website veilig en stabiel te laten werken.</p>
<p>Daarnaast gebruiken we <strong>Google Tag Manager</strong> en <strong>Google Analytics</strong> om te meten hoe bezoekers de website gebruiken (bijvoorbeeld welke pagina’s worden bekeken en of een contactformulier is verzonden). Dat helpt ons de site te verbeteren. Via Google Tag Manager kunnen meettags (waaronder Google Analytics) worden geladen. Na een succesvolle formulierinzending kunnen meetgegevens in je browser worden klaargezet (een zogeheten data layer) voor conversiemeting.</p>
<p>Google kan hierbij cookies of vergelijkbare technieken gebruiken en gegevens verwerken, mogelijk ook buiten de Europese Unie. Meer informatie vind je in het privacybeleid van Google. Waar toestemming vereist is, vragen we die voordat niet-noodzakelijke meetcookies worden geplaatst. Meer details over cookies op deze website vind je in onze <a href="/cookieverklaring/">cookieverklaring</a>.</p>

<h3>7. Met wie delen we gegevens?</h3>
<p>We delen persoonsgegevens alleen als dat nodig is voor de hierboven genoemde doelen:</p>
<ul>
<li><strong>Hosting</strong> — je gegevens staan op servers van onze hostingprovider, in beginsel binnen de Europese Unie.</li>
<li><strong>E-mailbezorging</strong> — notificaties over formulierinzendingen lopen via onze e-mailvoorziening.</li>
<li><strong>Google</strong> — via Google Tag Manager en Google Analytics voor het meten van websitegebruik, zoals beschreven onder “Cookies en tracking”.</li>
<li><strong>Wettelijke verplichting</strong> — als we daartoe verplicht zijn.</li>
</ul>
<p>Derden die namens ons verwerken, doen dat alleen in opdracht en voor zover nodig.</p>

<h3>8. Beveiliging</h3>
<p>We nemen passende technische en organisatorische maatregelen om persoonsgegevens te beschermen tegen verlies, misbruik en onbevoegde toegang. Geen enkele maatregel is 100% waterdicht; meld vermoedens van een incident via <a href="mailto:hallo@technosapiens.nl">hallo@technosapiens.nl</a>.</p>

<h3>9. Jouw rechten</h3>
<p>Je hebt — binnen de grenzen van de AVG — recht op inzage, rectificatie, wissing, beperking van de verwerking, bezwaar, en dataportabiliteit waar van toepassing. Je kunt ook een klacht indienen bij de Autoriteit Persoonsgegevens.</p>
<p>Stuur je verzoek naar <a href="mailto:hallo@technosapiens.nl">hallo@technosapiens.nl</a>. We reageren zo snel mogelijk, in ieder geval binnen de wettelijke termijnen. We kunnen vragen om je identiteit te bevestigen voordat we aan een verzoek voldoen.</p>

<h3>10. Wijzigingen</h3>
<p>We kunnen dit privacybeleid aanpassen. De actuele versie staat altijd op deze pagina. Laatst bijgewerkt: 15 december 2026.</p>
HTML;

$blockData = [
    'section_title' => '',
    '_section_title' => 'field_6a4ac67bc9b70',
    'title_heading_tag' => 'h2',
    '_title_heading_tag' => 'field_6a4ac67bc9b71',
    'title_heading_size' => 'h2',
    '_title_heading_size' => 'field_6a4ac67bc9b72',
    'content_blocks_0_content_indent' => '1',
    '_content_blocks_0_content_indent' => 'field_6a4ac67bc9b75',
    'content_blocks_0_content_text' => $policyHtml,
    '_content_blocks_0_content_text' => 'field_6a4ac67bc9b76',
    'content_blocks' => 1,
    '_content_blocks' => 'field_6a4ac67bc9b74',
    'section_margin_top' => 'mt-lg',
    '_section_margin_top' => 'field_6a4a4ab0b6dc0',
    'section_margin_bottom' => 'mb-lg',
    '_section_margin_bottom' => 'field_6156ab4c687e8',
    'section_vignet_top' => '1',
    '_section_vignet_top' => 'field_6aaeef9d735d6',
    'section_vignet_bottom' => '1',
    '_section_vignet_bottom' => 'field_6aaeefd2735d7',
    'background_type' => 'bands',
    '_background_type' => 'field_6aaef7702bdba',
    'background_bands_axis' => 'vertical',
    '_background_bands_axis' => 'field_6aaef7c42bdbb',
    'background_bands_size' => 'xlarge',
    '_background_bands_size' => 'field_6aaef84e3c58f',
    'background_bands_anim_dir' => 'center',
    '_background_bands_anim_dir' => 'field_6aaef8153c58e',
];

$contentBlock = [
    'blockName' => 'acf/section-section-content',
    'attrs' => [
        'name' => 'acf/section-section-content',
        'data' => $blockData,
        'mode' => 'preview',
    ],
    'innerBlocks' => [],
    'innerHTML' => '',
    'innerContent' => [],
];

$staticBlock = [
    'blockName' => 'acf/section-section-static-section',
    'attrs' => [
        'name' => 'acf/section-section-static-section',
        'data' => [
            'static_block' => 768,
            '_static_block' => 'field_6e4f5a6b7c8d1',
        ],
        'mode' => 'preview',
    ],
    'innerBlocks' => [],
    'innerHTML' => '',
    'innerContent' => [],
];

$newContent = serialize_blocks([$contentBlock, $staticBlock]);

$updated = wp_update_post([
    'ID' => $pageId,
    'post_content' => $newContent,
], true);

if (is_wp_error($updated)) {
    WP_CLI::error($updated->get_error_message());
}

$sensitivePatterns = [
    'thijs@technosapiens.nl',
    'technosapiens.test',
    'ts_gf_',
    'ts-form-entry',
    'ts_form_submit',
    'field_6b8c',
    'wp-login',
    'HMAC',
    'mysql',
    'KvK',
    'BTW',
];

$haystack = get_post($pageId)->post_content;
foreach ($sensitivePatterns as $pattern) {
    if (stripos($haystack, $pattern) !== false) {
        WP_CLI::warning("Sensitive pattern still present: {$pattern}");
    }
}

WP_CLI::success("Privacybeleid page {$pageId} updated with section-content. Static section kept.");
