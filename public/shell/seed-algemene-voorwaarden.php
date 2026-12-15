<?php
/**
 * One-off: fill Algemene voorwaarden with section-content.
 * Run: wp --path=public eval-file public/shell/seed-algemene-voorwaarden.php
 */

if (!defined('ABSPATH')) {
    exit(1);
}

$pageId = 141;
$page = get_post($pageId);
if (!$page || $page->post_type !== 'page' || $page->post_name !== 'algemene-voorwaarden') {
    $found = get_posts([
        'name' => 'algemene-voorwaarden',
        'post_type' => 'page',
        'post_status' => 'any',
        'numberposts' => 1,
    ]);
    if (empty($found)) {
        WP_CLI::error('Algemene voorwaarden page not found.');
    }
    $pageId = (int) $found[0]->ID;
    $page = $found[0];
}

$termsHtml = <<<'HTML'
<p>Deze algemene voorwaarden gelden voor alle opdrachten en offertes van Techno Sapiens. Ze regelen onder meer levering, betaling, intellectuele eigendom en aansprakelijkheid. Specifieke afspraken staan in je offerte; bij tegenstrijdigheid gaat die voor.</p>
<p>Versie: december 2026</p>

<h3>1. Definities</h3>
<p>In deze Algemene Voorwaarden worden de volgende begrippen met een beginhoofdletter gebruikt, zowel in enkelvoud als in meervoud. Onder deze begrippen wordt verstaan:</p>
<p><strong>1.1. Algemene Voorwaarden:</strong> deze algemene voorwaarden van Techno Sapiens.</p>
<p><strong>1.2. Techno Sapiens:</strong> Techno Sapiens, gevestigd te Burgemeester Mollaan 12, 5582 CK Aalst-Waalre, Nederland, ingeschreven in het handelsregister onder nummer 42146111.</p>
<p><strong>1.3. Diensten:</strong> de door Techno Sapiens krachtens de Overeenkomst aan Opdrachtgever te leveren diensten, waaronder bijvoorbeeld begrepen: het ontwerpen en ontwikkelen van websites en webapplicaties, technische gezondheidschecks en security-audits, AI-workflows en API-integraties, consultancy daaromheen, en nazorg of onderhoud voor zover dat in de Offerte is opgenomen.</p>
<p><strong>1.4. IE-Rechten:</strong> alle rechten van intellectuele eigendom en daarmee verwante rechten, zoals maar niet beperkt tot auteursrechten, merkrechten, handelsnaamrechten, rechten op domeinnamen en databankrechten.</p>
<p><strong>1.5. Opdrachtgever:</strong> iedere natuurlijke- of rechtspersoon die handelt in de uitoefening van een beroep of bedrijf en die een Overeenkomst heeft gesloten of zal sluiten met Techno Sapiens.</p>
<p><strong>1.6. Overeenkomst:</strong> de volledige overeenkomst tussen Techno Sapiens en Opdrachtgever betreffende levering van de Diensten, met inbegrip van de Offerte van Techno Sapiens, deze Algemene Voorwaarden, een eventuele tussen Partijen gesloten service level agreement en alle andere documenten die afspraken bevatten in het kader van de te leveren Diensten.</p>
<p><strong>1.7. Offerte:</strong> een door Techno Sapiens aan Opdrachtgever uitgebracht aanbod tot het sluiten van de Overeenkomst, waarin de te leveren Diensten, de prijs en eventuele overige (kern)voorwaarden zijn gespecificeerd. Aanvaarding van de Offerte door Opdrachtgever leidt, behoudens artikel 3.1, tot totstandkoming van de Overeenkomst.</p>
<p><strong>1.8. Partijen:</strong> Techno Sapiens en Opdrachtgever.</p>
<p><strong>1.9. Persoonsgegeven:</strong> elk gegeven betreffende een geïdentificeerde of identificeerbare natuurlijke persoon, zoals bedoeld in artikel 4 lid 1 Algemene Verordening Gegevensbescherming.</p>

<h3>2. Algemeen</h3>
<p><strong>2.1.</strong> Deze Algemene Voorwaarden zijn van toepassing op en maken onlosmakelijk deel uit van alle Overeenkomsten tussen Techno Sapiens en Opdrachtgever.</p>
<p><strong>2.2.</strong> Afwijkingen van deze Algemene Voorwaarden zijn alleen geldig indien deze uitdrukkelijk en schriftelijk door Techno Sapiens en Opdrachtgever zijn overeengekomen.</p>
<p><strong>2.3.</strong> Indien een bepaling nietig is of wordt vernietigd, blijven de overige bepalingen van kracht. Partijen zullen de betreffende bepaling vervangen door een bepaling die zoveel mogelijk aansluit bij de strekking en bedoeling daarvan.</p>
<p><strong>2.4.</strong> Bij tegenstrijdigheid tussen bepalingen uit verschillende onderdelen van de Overeenkomst geldt de onderstaande rangorde, waarbij het eerstgenoemde document steeds voorrang heeft op het later genoemde document: (i) aanbieding of offerte, (ii) service level agreement (indien van toepassing), (iii) deze Algemene Voorwaarden, (iv) overige documenten (indien van toepassing).</p>

<h3>3. Offertes en totstandkoming Overeenkomst</h3>
<p><strong>3.1.</strong> Offertes van Techno Sapiens zijn vrijblijvend en kunnen na aanvaarding binnen een redelijke termijn door Techno Sapiens worden herroepen.</p>
<p><strong>3.2.</strong> Offertes zijn geldig tot vier weken na dagtekening, tenzij schriftelijk anders is aangegeven.</p>
<p><strong>3.3.</strong> Opdrachtgever staat in voor de juistheid en volledigheid van de door of namens hem aan Techno Sapiens verstrekte gegevens waarop Techno Sapiens zijn Offerte baseert. Indien die gegevens niet juist of volledig blijken te zijn, heeft Techno Sapiens het recht om de Offerte dan wel de reeds tot stand gekomen Overeenkomst te wijzigen, op te zeggen of te ontbinden.</p>

<h3>4. Uitvoering van de Overeenkomst en levering</h3>
<p><strong>4.1.</strong> Techno Sapiens zal de Overeenkomst naar beste inzicht en vermogen en overeenkomstig de eisen van goed vakmanschap uitvoeren. De Overeenkomst draagt het karakter van een inspanningsverbintenis, tenzij en voor zover in de schriftelijke Overeenkomst Techno Sapiens uitdrukkelijk een resultaat heeft toegezegd en het betreffende resultaat tevens met voldoende bepaaldheid is omschreven. Eventuele afspraken over een service-niveau worden steeds schriftelijk overeengekomen in een afzonderlijke service level agreement.</p>
<p><strong>4.2.</strong> Termijnen voor levering of oplevering zijn indicatief en gelden niet als fatale termijnen, tenzij Partijen dit uitdrukkelijk en schriftelijk anders zijn overeengekomen.</p>
<p><strong>4.3.</strong> Indien is overeengekomen dat de Overeenkomst in fasen zal worden uitgevoerd, is Techno Sapiens gerechtigd de aanvang van de Diensten die tot een volgende fase behoren uit te stellen totdat Opdrachtgever resultaten van de daaraan voorafgaande fase schriftelijk heeft goedgekeurd.</p>
<p><strong>4.4.</strong> Techno Sapiens is gerechtigd de Overeenkomst geheel of gedeeltelijk door derden te laten uitvoeren althans derden bij de uitvoering van de Overeenkomst in te schakelen. In een zodanig geval blijft Techno Sapiens tegenover Opdrachtgever verantwoordelijk voor een juiste en tijdige uitvoering van de Overeenkomst.</p>
<p><strong>4.5.</strong> Diensten, waaronder mede begrepen deelopleveringen, tussenresultaten en/of opgeleverde fasen, gelden als geaccepteerd indien Opdrachtgever niet binnen vijf (5) werkdagen na aflevering daarvan schriftelijk en gemotiveerd heeft onderbouwd waarom deze niet worden geaccepteerd. Bij afkeuring zal Techno Sapiens de betreffende Diensten binnen redelijke termijn aanpassen of vervangen en wordt de acceptatiefase herhaald. Indien één van de Partijen na een redelijk aantal herstelpogingen (ten minste twee) verdere aanpassingen niet meer zinvol acht, heeft die Partij het recht om de Overeenkomst op te zeggen. In dat geval worden de reeds geleverde Diensten pro rata afgerekend. Na opzegging heeft Opdrachtgever niet langer het recht om de afgekeurde Diensten te gebruiken.</p>
<p><strong>4.6.</strong> Het risico van verlies, diefstal, verduistering of beschadiging van zaken, producten, informatie/data, documenten of programma’s die in het kader van de uitvoering van de Overeenkomst tot stand worden gebracht of gebruikt worden, gaat over op Opdrachtgever op het moment dat deze in de feitelijke beschikkingsmacht van Opdrachtgever of een hulppersoon van Opdrachtgever worden gebracht.</p>
<p><strong>4.7.</strong> Na acceptatie kan Opdrachtgever gedurende dertig (30) dagen schriftelijk melden dat er sprake is van aan Techno Sapiens toe te rekenen gebreken in functionaliteit of techniek. Techno Sapiens zal dergelijke gebreken binnen redelijke termijn herstellen. Deze reclametermijn doet geen afbreuk aan de acceptatie zoals bedoeld in artikel 4.5. Meldingen die betrekking hebben op wijzigingen, uitbreidingen of nieuwe functionaliteiten gelden niet als gebreken, maar als wijziging van de opdracht en/of meerwerk conform artikel 6. Na afloop van de reclametermijn vervalt het recht van Opdrachtgever om zich op dergelijke gebreken te beroepen, tenzij Opdrachtgever aantoont dat hij de gebreken redelijkerwijs niet eerder had kunnen ontdekken.</p>

<h3>5. Prijzen en betalingsvoorwaarden</h3>
<p><strong>5.1.</strong> Tenzij anders aangegeven zijn alle prijzen in euro’s, exclusief omzetbelasting (BTW) en andere heffingen van overheidswege.</p>
<p><strong>5.2.</strong> Facturen worden door Opdrachtgever binnen veertien (14) dagen na factuurdatum betaald, tenzij schriftelijk anders overeengekomen.</p>
<p><strong>5.3.</strong> Techno Sapiens heeft het recht om Diensten en (digitale) resultaten onder zich te houden totdat Opdrachtgever aan al zijn betalingsverplichtingen heeft voldaan, en is gerechtigd de uitvoering van de Diensten op te schorten indien Opdrachtgever niet tijdig betaalt, zonder dat hiervoor een voorafgaande ingebrekestelling is vereist.</p>
<p><strong>5.4.</strong> Wijzigingen van prijzen voor duurovereenkomsten of onderhoud vinden alleen plaats indien en voor zover dat in de Offerte of Overeenkomst is overeengekomen, of na voorafgaand schriftelijk overleg met Opdrachtgever.</p>
<p><strong>5.5.</strong> Klachten over facturen dienen binnen veertien (14) dagen na factuurdatum schriftelijk aan Techno Sapiens te worden gemeld. Dergelijke klachten schorten de verplichting tot betaling niet op.</p>
<p><strong>5.6.</strong> Techno Sapiens is gerechtigd Opdrachtgever tussentijds en/of op basis van voorschotten te factureren, te verrekenen dan wel zekerheid voor nakoming door Opdrachtgever te verlangen.</p>

<h3>6. Wijziging van de opdracht, c.q. meerwerk</h3>
<p><strong>6.1.</strong> Indien de omvang of inhoud van de Overeenkomst op verzoek of met instemming van Opdrachtgever wordt gewijzigd, zal Techno Sapiens Opdrachtgever informeren over de invloed die dit heeft op de overeengekomen planning en het overeengekomen honorarium.</p>
<p><strong>6.2.</strong> Extra werkzaamheden (meerwerk) worden op nacalculatiebasis aan de hand van de op dat moment gebruikelijke tarieven in rekening gebracht, tenzij uitdrukkelijk schriftelijk anders is overeengekomen.</p>
<p><strong>6.3.</strong> Meerwerk wordt in beginsel alleen uitgevoerd na overleg met Opdrachtgever over de verwachte impact op planning en kosten, behoudens spoedeisende situaties waarin voorafgaand overleg redelijkerwijs niet mogelijk is. In dat laatste geval informeert Techno Sapiens Opdrachtgever zo spoedig mogelijk achteraf.</p>

<h3>7. Verplichtingen Opdrachtgever</h3>
<p><strong>7.1.</strong> Opdrachtgever draagt er zorg voor dat alle door Techno Sapiens gevraagde gegevens en/of inlichtingen tijdig worden verstrekt en verleent alle door Techno Sapiens verlangde medewerking.</p>
<p><strong>7.2.</strong> Indien benodigde gegevens niet tijdig worden verstrekt, heeft Techno Sapiens het recht de uitvoering op te schorten en/of de uit de vertraging voortvloeiende extra kosten volgens de alsdan geldende gebruikelijke tarieven in rekening te brengen.</p>
<p><strong>7.3.</strong> Voor zover in het kader van de Overeenkomst gebruikersnamen en/of wachtwoorden worden verstrekt, is Opdrachtgever daarvoor verantwoordelijk en zelfstandig aansprakelijk voor eventueel misbruik.</p>
<p><strong>7.4.</strong> Opdrachtgever is zelf verantwoordelijk voor moderne en up-to-date hardware, alsmede voor een adequate verbinding met het internet, voor zover nodig voor het gebruik van de Diensten.</p>
<p><strong>7.5.</strong> Opdrachtgever zal zich ten aanzien van door hem openbaar te maken informatie of materialen alsmede het internetgebruik te allen tijde opstellen zoals van een zorgvuldig gebruiker verwacht mag worden, en geen informatie opslaan, verspreiden of gebruiken in strijd met wetgeving, de Overeenkomst of redelijke aanwijzingen van Techno Sapiens.</p>
<p><strong>7.6.</strong> Voor zover voor de Diensten licenties, accounts of abonnementen van derden vereist zijn (bijvoorbeeld hosting bij een derde, domeinnamen, plugins, thema’s, SaaS-diensten of AI-/API-diensten), komen deze voor rekening en verantwoordelijkheid van Opdrachtgever, tenzij in de Offerte uitdrukkelijk anders is vermeld. Techno Sapiens zal Opdrachtgever tijdig informeren indien dergelijke licenties of rechten noodzakelijk zijn. Indien Opdrachtgever deze niet tijdig verstrekt, is Techno Sapiens gerechtigd de uitvoering op te schorten en/of de gevolgen daarvan als meerwerk in rekening te brengen.</p>

<h3>8. (Tussentijdse) beëindiging en de gevolgen daarvan</h3>
<p><strong>8.1.</strong> Een Overeenkomst geldt voor de duur zoals in de Offerte is vastgelegd.</p>
<p><strong>8.2.</strong> Een Overeenkomst voor bepaalde tijd kan gedurende de overeengekomen looptijd niet tussentijds worden opgezegd, tenzij Partijen uitdrukkelijk schriftelijk anders zijn overeengekomen.</p>
<p><strong>8.3.</strong> Een Overeenkomst voor bepaalde tijd eindigt van rechtswege na afloop van de looptijd, tenzij Partijen schriftelijk een nieuwe Overeenkomst of verlenging overeenkomen. Er is geen stilzwijgende verlenging.</p>
<p><strong>8.4.</strong> Indien een Overeenkomst voor onbepaalde tijd is aangegaan, kunnen Partijen deze schriftelijk opzeggen met inachtneming van een opzegtermijn van één (1) maand, tenzij Partijen uitdrukkelijk schriftelijk anders zijn overeengekomen.</p>
<p><strong>8.5.</strong> Elke Partij is gerechtigd de Overeenkomst geheel of gedeeltelijk te ontbinden in geval van faillissement, surséance van betaling, beëindiging of stillegging van de onderneming van de andere Partij, of indien de andere Partij wordt toegelaten tot de wettelijke schuldsaneringsregeling voor natuurlijke personen (WSNP) dan wel een minnelijk schuldregelingstraject dat de nakoming van de Overeenkomst wezenlijk belemmert.</p>
<p><strong>8.6.</strong> Bij ontbinding blijven bedragen voor reeds geleverde Diensten verschuldigd en direct opeisbaar.</p>
<p><strong>8.7.</strong> Indien de Overeenkomst eindigt, zal Techno Sapiens op verzoek van Opdrachtgever redelijke medewerking verlenen om de Diensten over te dragen naar een derde partij (voor zover technisch en praktisch mogelijk), tegen de hiervoor geldende tarieven van Techno Sapiens, op voorwaarde dat Opdrachtgever aan al zijn (betalings)verplichtingen uit de Overeenkomst heeft voldaan.</p>
<p><strong>8.8.</strong> Artikelen die gezien hun aard bestemd zijn om na het einde van de Overeenkomst van toepassing te blijven, blijven onverminderd van kracht na beëindiging.</p>

<h3>9. IE-Rechten</h3>
<p><strong>9.1.</strong> Tenzij in de Overeenkomst anders is bepaald, berusten alle IE-Rechten die rusten op de in het kader van de Overeenkomst verleende Diensten alsmede op alle andere materialen of informatie die Techno Sapiens ter beschikking heeft gesteld, uitsluitend bij Techno Sapiens en/of zijn licentiegevers.</p>
<p><strong>9.2.</strong> Alle IE-Rechten die specifiek ontstaan door de uitvoering van de Diensten worden, nadat Opdrachtgever alle op grond van de Overeenkomst verschuldigde bedragen volledig heeft voldaan, overgedragen aan Opdrachtgever. Techno Sapiens behoudt het onherroepelijke, onbeperkte en eeuwigdurende recht om de Diensten en de voor de uitvoering van de Overeenkomst gebruikte materialen (zoals ontwerpen, software, (elektronische) bestanden, rapporten en formats) te gebruiken ten behoeve van eigen promotie en/of publiciteit, met dien verstande dat naam, logo of andere herleidbare klantgegevens van Opdrachtgever alleen worden gebruikt na voorafgaande schriftelijke toestemming van Opdrachtgever, tenzij anders bepaald in de Overeenkomst.</p>
<p><strong>9.3.</strong> Techno Sapiens garandeert niet dat de geleverde Diensten of resultaten daarvan geen inbreuk maken op (intellectuele) eigendomsrechten van derden. Mocht door een derde worden gesteld dat sprake is van een inbreuk en dit naar het oordeel van Techno Sapiens aannemelijk is, is Techno Sapiens uitsluitend gehouden om, naar eigen keuze, (i) de betreffende Diensten of resultaten te wijzigen zodat de gestelde inbreuk wordt weggenomen, of (ii) deze te vervangen door functioneel gelijkwaardige resultaten.</p>
<p><strong>9.4.</strong> Techno Sapiens doet uitdrukkelijk geen afstand van zijn persoonlijkheidsrechten genoemd in artikel 25 Auteurswet.</p>
<p><strong>9.5.</strong> Opdrachtgever garandeert dat door hem aangeleverde materialen geen inbreuk maken op IE-Rechten van derden. Techno Sapiens heeft ter zake geen onderzoeksplicht en Opdrachtgever vrijwaart Techno Sapiens voor aanspraken van derden die voortvloeien uit het gebruik daarvan.</p>
<p><strong>9.6.</strong> Techno Sapiens is gerechtigd open source software te gebruiken bij de uitvoering van de Overeenkomst. Techno Sapiens zal zich redelijkerwijs inspannen om open source componenten te kiezen die, gelet op reputatie, veiligheid, onderhoud en compatibiliteit, geschikt zijn voor de overeengekomen Diensten. Deze selectie vormt een inspanningsverplichting en houdt geen garantie in. Op open source software zijn de relevante licentievoorwaarden van derden van toepassing, welke door Opdrachtgever worden aanvaard. Techno Sapiens is niet aansprakelijk voor gebreken in open source software of voor de gevolgen van licentievoorwaarden van derden.</p>

<h3>10. Privacy</h3>
<p><strong>10.1.</strong> Indien Techno Sapiens Persoonsgegevens verwerkt voor Opdrachtgever, treedt Techno Sapiens op als verwerker en Opdrachtgever als verwerkingsverantwoordelijke in de zin van de AVG. Indien vereist sluiten Partijen een verwerkersovereenkomst. Voor de verwerking van persoonsgegevens via de website van Techno Sapiens geldt het privacybeleid op <a href="https://technosapiens.nl/privacybeleid/">technosapiens.nl/privacybeleid/</a>.</p>

<h3>11. Vertrouwelijkheid</h3>
<p><strong>11.1.</strong> Partijen zullen alle informatie die zij in het kader van de Overeenkomst van elkaar ontvangen en die als vertrouwelijk is aangeduid of naar haar aard vertrouwelijk is (“Vertrouwelijke Informatie”), strikt vertrouwelijk behandelen, uitsluitend gebruiken voor de uitvoering van de Overeenkomst, en daarbij minimaal dezelfde zorgvuldigheid in acht nemen als voor eigen vertrouwelijke informatie. Verstrekking aan medewerkers of derden vindt alleen plaats indien noodzakelijk.</p>
<p><strong>11.2.</strong> De verplichtingen uit dit artikel gelden niet voor Vertrouwelijke Informatie die reeds openbaar was, rechtmatig van een derde is verkregen of op grond van de wet moet worden verstrekt aan derden.</p>

<h3>12. Aansprakelijkheid</h3>
<p><strong>12.1.</strong> De aansprakelijkheid van Techno Sapiens voor schade als gevolg van een toerekenbare tekortkoming of onrechtmatige daad is beperkt tot vergoeding van directe schade tot maximaal het bedrag dat Opdrachtgever voor de betreffende Overeenkomst verschuldigd is, waarbij bij duurovereenkomsten de vergoeding over één (1) jaar geldt.</p>
<p><strong>12.2.</strong> Techno Sapiens is niet aansprakelijk voor indirecte schade, waaronder begrepen, maar niet beperkt tot, gevolgschade, verlies en/of beschadiging van gegevens, winstderving en omzetderving.</p>
<p><strong>12.3.</strong> De aansprakelijkheid voor fouten of kwetsbaarheden in software van derden, voor AI- of API-diensten van derden, of voor de werking van koppelingen met systemen van derden, is uitdrukkelijk uitgesloten.</p>
<p><strong>12.4.</strong> Techno Sapiens spant zich in om de Diensten met passende zorgvuldigheid en volgens gangbare beveiligingspraktijken uit te voeren. Absolute veiligheid tegen datalekken, hacks, malware of andere beveiligingsincidenten kan echter niet worden gegarandeerd. Techno Sapiens is niet aansprakelijk voor schade door een datalek, hack of ander beveiligingsincident, voor zover dat het gevolg is van: (i) handelen of nalaten van Opdrachtgever (waaronder zwakke of gedeelde wachtwoorden, onjuiste rechten, of het niet tijdig doorvoeren van updates of beveiligingsadvies), (ii) software, hosting, plugins, thema’s of diensten van derden, of (iii) omstandigheden buiten de redelijke invloedssfeer van Techno Sapiens. Voor zover een incident wél aan Techno Sapiens toe te rekenen is, blijft de aansprakelijkheid beperkt overeenkomstig dit artikel 12. Melding, herstel en eventuele wettelijke meldplichten worden in overleg opgepakt; Opdrachtgever blijft verwerkingsverantwoordelijke voor eigen systemen en gegevensstromen, tenzij schriftelijk anders overeengekomen.</p>
<p><strong>12.5.</strong> De in dit artikel genoemde beperkingen gelden niet in geval van schade die het gevolg is van opzet of bewuste roekeloosheid van Techno Sapiens.</p>
<p><strong>12.6.</strong> Het gebruik van de Diensten komt volledig voor rekening en risico van Opdrachtgever. Opdrachtgever vrijwaart Techno Sapiens voor aanspraken van derden die voortvloeien uit het gebruik van de Diensten en de door of namens Opdrachtgever aangeleverde informatie of materialen.</p>

<h3>13. Overmacht</h3>
<p><strong>13.1.</strong> Er is geen sprake van een toerekenbare tekortkoming in de nakoming van de Overeenkomst door Partijen indien sprake is van overmacht. Onder overmacht wordt onder meer begrepen onderbrekingen van de toelevering van elektriciteit, stakingen, oproer, overheidsmaatregelen, brand, natuurrampen, overstromingen, tekortkomingen van toeleveranciers van Partijen, tekortkomingen van door Partijen ingeschakelde derden, storingen in verbinding met internet, hardwarestoringen en storingen in (telecommunicatie)netwerken.</p>
<p><strong>13.2.</strong> Indien de overmacht ten minste dertig (30) dagen voortduurt, zijn Partijen gerechtigd de Overeenkomst op te zeggen, zonder dat zij gehouden zijn tot vergoeding van enige schade of compensatie ter zake deze opzegging.</p>

<h3>14. Overdracht van rechten en verplichtingen</h3>
<p><strong>14.1.</strong> De rechten en verplichtingen uit de Overeenkomst kunnen door Partijen slechts aan derden worden ge(sub)licentieerd en/of overgedragen indien de andere Partij hiermee schriftelijk akkoord gaat.</p>

<h3>15. Toepasselijk recht en bevoegde rechter</h3>
<p><strong>15.1.</strong> Op deze Algemene Voorwaarden is uitsluitend Nederlands recht van toepassing.</p>
<p><strong>15.2.</strong> De toepasselijkheid van het Weens Koopverdrag is uitgesloten.</p>
<p><strong>15.3.</strong> Geschillen die tussen Techno Sapiens en Opdrachtgever ontstaan in het kader van of in verband met de Overeenkomst worden voorgelegd aan de bevoegde rechter van de vestigingsplaats van Techno Sapiens.</p>

<p>
Techno Sapiens<br>
Burgemeester Mollaan 12<br>
5582 CK Aalst-Waalre<br>
Nederland<br>
KvK: 42146111<br>
E-mail: <a href="mailto:hallo@technosapiens.nl">hallo@technosapiens.nl</a><br>
Telefoon: <a href="tel:+31620932947">+31 (0)6 2093 2947</a><br>
Website: <a href="https://technosapiens.nl/">technosapiens.nl</a>
</p>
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
    'content_blocks_0_content_text' => $termsHtml,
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
    'Bigfly',
    'BigFly',
];

$haystack = get_post($pageId)->post_content;
foreach ($sensitivePatterns as $pattern) {
    if (stripos($haystack, $pattern) !== false) {
        WP_CLI::warning("Sensitive pattern still present: {$pattern}");
    }
}

WP_CLI::success("Algemene voorwaarden page {$pageId} updated with section-content. Static section kept.");
