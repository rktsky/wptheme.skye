# Yoast und die aktive Inhaltsquelle

Skye 3.5.0 stellt zwei ausdrückliche Anbindungen für eigene Projektinhalte bereit.
Es installiert keine Plugins und kennt keine Builderlayouts eines Kundenprojekts.
Die [Quellenwahl](editor-sources.md) koppelt ihren tatsächlich bereiten Controller
standardmässig an Yoast: Nur die aktive Quelle geht in die Analyse ein. Ohne
bekanntes Quellenprofil und ohne Projektfilter bleiben Analyse und Auslieferung
unverändert; es kommen keine Editorassets oder Feldwerteabfragen hinzu.

Yoast SEO und das Originalplugin
[ACF Content Analysis for Yoast SEO](https://wordpress.org/plugins/acf-content-analysis-for-yoast-seo/)
bleiben separate Installationen. Bei Skye mit ACF und Yoast gehört dieses Add-on
zum Projektsetup. Seine native Sammlung genügt, solange sie die tatsächlich
sichtbare Quelle vollständig und einmal erfasst.

## Gespeicherte Inhalte und Bildsuche

`skye_yoast_analysis_content` erhält drei Argumente:

| Argument | Vertrag |
| --- | --- |
| `$projection` | Anfangs `null`; ein früherer Projektfilter kann schon eine Projektion geliefert haben. |
| `$post` | Das genaue `WP_Post`-Objekt aus Yoasts zweitem Filterargument, unabhängig vom globalen Loop. |
| `$incoming` | Der bisherige Inhalt von `wpseo_pre_analysis_post_content`. |

Ein String ist die **vollständige** aktive Projektion. Auch ein leerer String ist
ein gültiges Ergebnis. `null`, unbekannte Typen oder eine Exception behalten
den aktiven Standard: bei einem bekannten Builder leer, sonst `$incoming`.
Eine bekannte Editorquelle bleibt bei Core-Inhalt und ruft keinen Buildermapper
auf. Skye ruft den Projektfilter nur für öffentliche, zugängliche
Datensätze ohne Passwort auf. Nicht veröffentlichte und private Inhalte bleiben
nativ. Die bestehende Skye-Zugriffsgrenze gilt zusätzlich.

Der Projektcallback prüft seinen eigenen Post Type und seine aktive Quelle,
bevor er Felder liest. Er verwendet echte sichtbare Überschriften, Links und
Attachmentdaten. Er rendert weder die gesamte Seite noch Formulare, führt keine
Providerabfragen aus und schreibt weder Inhalte noch Yoast-Bewertungen.
Projektfremde Fälle geben die frühere Projektion unverändert zurück. Eine gültig
gespeicherte Quellenwahl bleibt auch bei einem weggefallenen Builderprofil
verbindlich: Der inaktive Editor wird nicht als Ersatz für Builderbilder gelesen.
Für noch nicht verwaltete Datensätze gelten die bekannten nativen Profilgrenzen.

Der PHP-Filter ist **kein reiner Editorhook**: Yoast 28.8 verwendet ihn über
`WPSEO_Content_Images::get_images()` für die Bildsuche. Eine Projektion kann somit
Indexables und Social-Metadaten beeinflussen. Explizite Social-/Beitragsbilder,
wirkliche Bildbeschreibungen und Bildmetadaten müssen im Projekt geprüft werden.
Keine ORM-Felder verändern oder erfundene Bilder wählen, um Abfragen zu sparen.
Gemeinsame Firmen- oder Kartenmodelle nur laden, wenn der betreffende Abschnitt
sie wirklich benötigt. Nach einem tatsächlichen Quellenwechsel die abgeleiteten
Social-Metadaten über den normalen nativen Save erneut prüfen. Der nachgelagerte
Yoast-Indexer ist kein Anlass für direkte ORM-Schreibzugriffe. Bei einem
abgelehnten direkten POST die [getrennten Speicherphasen](editor-sources.md#grenze-bei-abgelehnten-speicheraufrufen)
berücksichtigen: Coreinhalt kann bereits neu sein, während ACF und die
Quellenauswahl ihren bisherigen Stand behalten.

## Ungespeicherte Änderungen im Editor

Beim bereiten nativen Skye-Quellencontroller lädt Skye den kleinen Adapter
`content-sources-yoast.js` automatisch. Er wartet auf `getSource()` und das
Dokumentereignis `skye:content-source:change`, liest den Controller direkt und
vertraut keinem Ereignispayload. Builder liefert vor dem originalen ACF-Append
keinen inaktiven Core-Editorbody; Editor verwirft nach dem Append den inaktiven
ACF-Beitrag. Es wird nichts aus Strings herausgerechnet und kein Feld kollektiv
auf eine Blacklist gesetzt. Andere ACF-Felder bleiben Verantwortung des
originalen Collectors; unbekannte Layouts werden nicht semantisch erfunden.

Eigene vollständige semantische Projektionen bleiben optional. Ein Projekt
registriert seinen eigenen Editoradapter vor Priorität 21 von
`admin_enqueue_scripts`. Dessen native Script-Abhängigkeiten enthalten
`skye-yoast-analysis` und die tatsächlich benötigten Projekt-/ACF-Abhängigkeiten.
Das Asset muss im eigenen Buildmanifest vorhanden sein.

Der Filter `skye_yoast_analysis_editor` erhält das kleine Standardprofil der
bereiten Quellenwahl oder `null` sowie das genaue aktuelle `WP_Post`-Objekt. Für seine bekannten Dokumente liefert das Projekt:

```php
array( 'id' => 'customer', 'script' => 'customer-yoast-analysis' )
```

Beide Werte sind begrenzte Bezeichner mit Buchstabe am Anfang und anschliessend
Buchstaben, Ziffern, `_` oder `-`; maximal 64 Zeichen. Für fremde Dokumente
bleibt das vorherige Filterergebnis erhalten. Der Projektcallback soll keine
Kartenkataloge oder entfernten Daten laden, um erst über seine Zuständigkeit
zu entscheiden.

Skye lädt den Adapter nur auf `post.php`/`post-new.php`, wenn Screen und
Post Type übereinstimmen und `current_user_can( 'edit_post', $post->ID )`
erfüllt ist. Entwürfe können hier durch den berechtigten Editor analysiert
werden; das ist von der öffentlichen PHP-Bildsuche getrennt. Fehlende Builds,
unbekannte Konfigurationen, ein bereits ausgeführter Projektadapter oder ein
vorher fremd registriertes `skye-yoast-analysis`-Handle behalten native
Auslieferung. Lokalisiert wird ausschliesslich die Projektkennung. Eine gültige eigene
Editorzuordnung kann die Standardkennung ersetzen; der Quellenadapter verwendet
anschliessend genau diese Kennung. Sein nativer Abhängigkeitsgraph hält ihn hinter
`skye-yoast-analysis` und dem geprüften Quellencontroller. Fremde Controllerhandles
oder unvollständige Builds aktivieren diese Standardkopplung nicht.

Ist das originale ACF-Add-on geladen oder sein Handle registriert, muss dessen
Scriptrecord zur geprüften 3.2 passen: Version, originale Plugin-URL und
Abhängigkeiten `jquery`/`underscore`. Fehlt dieser Record oder ist er unbekannt,
bleibt die gesamte Live-Brücke aus. Der interne Append-Auftrag wird damit nicht
pauschal für künftige Add-on-Versionen angenommen. Das Add-on veröffentlicht
keine eigene Versionskonstante; sein nativer Scriptrecord trägt den Headerwert.
Ohne Add-on bleibt eine reine Yoast-Projektion möglich. Der PHP-Vertrag für
gespeicherte Inhalte ist davon unabhängig.

Im eigenen Adapter wird genau ein Callback angemeldet:

```js
const analysis = window.SkyeYoastAnalysis;
analysis.register( 'customer', ( beforeAcf, combined ) => {
	const source = readCurrentOwnedSource();
	if ( source === 'editor' ) return beforeAcf;
	if ( source !== 'builder' ) return null;
	return projectCurrentVisibleContent();
} );
```

`readCurrentOwnedSource()` und `projectCurrentVisibleContent()` sind die
bestehenden projektspezifischen Funktionen, keine von Skye gelieferten
Feldsammler. Sie lesen die tatsächlichen ungespeicherten ACF-/TinyMCE-Werte.
Die Projektion ist synchron und enthält nur die aktive sichtbare Quelle.
Konfigurations-IDs, inaktive Entwürfe, Formular-UI und Footertexte werden
nicht als Seiteninhalt angehängt. Überschriftenebenen, reale Links und Bilder
entsprechen den tatsächlichen Templates.

Skye aktualisiert die Analyse beim Quellenwechsel und bei der Bildwahl im
aktiven Seitenbaukasten. Der ACF-Mediathekdialog kann das Ereignis `change`
am versteckten Eingabefeld ausschliesslich über jQuery auslösen. Der Adapter
beobachtet deshalb Bild- und Galeriefelder am gemeinsamen Baukasten. Das
erfasst auch neu eingefügte Zeilen. ACF-Kopiervorlagen und Felder ausserhalb
des Baukastens bleiben ausgenommen. Das ACF-Add-on lädt die Anhangsdaten.

Für weitere Änderungen an der eigenen Projektion ruft der Projektadapter
`analysis.refresh( 'customer' )` auf, etwa nach Texteingaben in TinyMCE oder
dem Umsortieren einer Auswahl. Der Aufruf bündelt Ereignisse über 100 ms
und verwendet Yoasts `pluginReloaded()`. Er speichert keine Inhalte.
`register()` bestätigt die Annahme des Callbacks, auch wenn Yoast
noch nicht bereit ist. `refresh()` liefert bis zur nativen Registrierung
`false`. Eine asynchron geladene Projektdatei kann sich vor oder nach
`YoastSEO:ready` anmelden.

## Collector, Reihenfolge und Fehler

Das unveränderte ACF-Add-on 3.2 sammelt bei Analysepriorität 10. Skye merkt sich
bei 5 den ursprünglichen Eingang und liest genau einmal die aktuelle Quellenwahl.
Ein bestätigter Builder erhält vor dem Append einen leeren Core-Eingang; bei 20
bleibt ohne semantischen Callback der originale ACF-Beitrag. Eine bestätigte
Editorquelle erhält bei 20 den ursprünglichen Core-Eingang ohne ACF-Append zurück.

Die API `analysis.setSource( id, getter )` nimmt genau einen synchronen
Quellenbesitzer an. Der automatische Adapter verbindet hierfür den geprüften
`window.SkyeContentSources`-Controller. Der Getter liefert `builder` oder `editor`.
Ein noch nicht bereiter, ersetzter oder fehlerhafter Controller liefert keinen
Mode: Dann bleiben der gesamte native Eingang und der ACF-Append erhalten;
ein semantischer Callback wird in diesem unbekannten Zyklus nicht aufgerufen.
Der originale Collector wird weder entfernt noch verändert.

Eine Quellenpolicy allein kann die Bridge registrieren. Ein semantischer
Callback darf später über `register()` folgen. Er erhält weiterhin den
ursprünglichen Eingang vor ACF und den tatsächlichen kombinierten Beitrag nach
ACF. Bei bekanntem Builder enthält dieser kombinierte Beitrag den inaktiven
Corebody bereits nicht mehr. `null`, falsche Typen oder Exceptions im optionalen
Mapper behalten den nativen Beitrag der **bestätigten aktiven** Quelle.
Ohne Quellenpolicy bleibt der bisherige semantische Vertrag erhalten: fehlende
oder fehlerhafte Mapper behalten den vollständigen kombinierten Eingang.

Es gibt **keinen PHP-Leaf-Ausschluss**: Das Add-on bietet dafür einen
serverseitigen Namensfilter, aber keinen öffentlichen JS-Filter mit einer
an die tatsächliche Callbackbereitschaft gebundenen Lebensdauer. Ein
vorzeitig gesetzter Ausschluss könnte den Fallback unvollständig machen.

Der gespeicherte Eingang und seine Quellenwahl werden einmal pro synchroner
Analyse verbraucht; ein abgebrochener Durchlauf verfällt an der nächsten
Microtask-Grenze. Ohne passenden aktuellen Eingang erfolgt keine Projektion.
Der in Yoast 28.8 gelesene native Modifikationslauf ist synchron und sortiert
nach Priorität. Ein fremder Beitrag zwischen 5 und 20 gehört zu `combined`;
ein vollständiger semantischer Ersatz muss ihn gegebenenfalls ausdrücklich
einbeziehen. Beiträge nach 20 behalten ihre native Reihenfolge. Das ist im
Projekt zu prüfen, kein allgemeiner Konfliktlöser für weitere Integrationen.

Vor der Übernahme bestehende **eigene** Analysebrücken und deren Leaf-Ausschlüsse
ablösen. Zwei parallel registrierte Projektprojektionen sind kein unterstützter
Zusammenschluss. Originalplugins bleiben unverändert. Der alte
Rocketsky-Adapter liefert das belegte Semantik-Learning, seine festen
`field_rs_*`-/CPT-/Layoutzuordnungen gehören weiterhin ins Kundenprojekt.

## Prüfung

`tests/yoast-analysis.test.cjs` führt die echte Skye-JavaScriptdatei mit
geordneten nativen API-Gegenstellen aus. Abgedeckt sind Collector-Fallback,
komplette aktive Quelle, ungespeicherte Änderungen und gebündeltes Refresh,
beide Initialisierungsreihenfolgen, Quellenpolicy ohne Mapper, aktive Rückfälle,
einmalige Modussnapshots, Fehler, aktuelle Eingangszuordnung und spätere fremde
Beiträge. Der kleine automatische Adapter wird mit derselben Produktionsquelle
geprüft, einschliesslich bereitem, noch unbereitem und ersetztem Controller. Das ist kein Browser- oder nativer Yoast-Worker-Test.

`tests/yoast-analysis-native.php` verwendet eine isolierte lokale
WordPress-/SQLite-Installation mit veröffentlichtem Standarddokument und Admin.
Es prüft die tatsächlichen Core-Hooks, öffentliche/private Identitäten,
Fehlerrückgaben, vollständige Script-Abhängigkeiten und fremde Handles. Mit
originalem ACF prüft es zusätzlich lokale Felddefinitionen, die Quellenkopplung
und den nativen Scriptgraphen; eine ausdrücklich benannte Metadatengegenstelle
liefert den gewählten Mode ohne CMS-Schreibzugriff. Wenn das Original Yoast
geladen ist, wird auch seine echte Bildsuche geprüft.
Die [ursprüngliche Abnahme](project-learnings-3.5.0.md) beschreibt Skye 3.5.0.
Die [Editorprüfungen](testing.md#editorcache-und-yoast) dokumentieren die
zusätzlichen Tests auf Basis von 3.6.1.

Im Kundenprojekt die asynchrone native Analyse abschliessen lassen, speichern,
neu laden und beide Register mit ihren einzelnen Meldungen prüfen. Gesamtampeln
ersetzen keine Prüfung offener roter/oranger Hinweise. Scores werden nie
zugewiesen oder kopiert. Canonicals, Social-Bilder, JSON-LD und echte ungecachte
Frontendabfragen separat kontrollieren; die Editoranzeige beweist diese
Produktionsverträge nicht.

### Editor mit und ohne HTTP-Cache

Für den normalen Redaktionsablauf alle Tabs mit `newPage()` desselben
[Prüflaufs](../tools/testing/editor-network.cjs) öffnen. Ein neuer Lauf
beginnt mit einem eigenen Chromium-Kontext. Für den Belastungstest
`{cache: false}` übergeben. So bleiben die Sperren für externe Abrufe
gleich und nur die Nutzung des Browsercaches ändert sich.

```js
const {createEditorRun} = require('./tools/testing/editor-network.cjs');
const editor = await createEditorRun(browser, origin);
try {
	for (const url of editUrls) {
		const tab = await editor.newPage();
		await tab.page.goto(url);
		await tab.waitForAnalysis();
		tab.assertHealthy();
		await tab.page.close();
	}
} finally {
	await editor.close();
}
```

Das Beispiel setzt einen laufenden Chromium-Browser voraus. Für geschützte
Seiten zuerst über einen eigenen Tab desselben Laufs anmelden. Die
[Prüfung mit Yoast](../tests/browser-yoast-native.cjs) zeigt den vollständigen
Ablauf in der [lokalen Installation](testing-setup.md#wordpress-mit-yoast-seo).
Sie verwendet zwei Seiten ohne ACF. Projektspezifische Adapter nur dort
prüfen, wo das Theme sie tatsächlich registriert.

Im normalen Lauf weder `page.route()` noch `context.route()` registrieren.
[Playwright-Routing](https://playwright.dev/docs/api/class-browsercontext#browser-context-route)
schaltet den HTTP-Cache bereits beim Einrichten der Route aus. Die [CDP-Regeln](https://chromedevtools.github.io/devtools-protocol/tot/Network/#method-setBlockedURLs)
lassen in jedem vorbereiteten Tab die eigene Kombination aus Protokoll,
Host und Port zu. Weitere HTTP-Ziele sind gesperrt. Die Regeln gelten
nur für diese Tabs. Pop-ups und separat erstellte Seiten brauchen eine
eigene Prüfung. Der Lauf erlaubt HTTPS sowie HTTP auf `127.0.0.1` und
blockiert Service Worker.

Wenn die Analyse ausbleibt, den ersten fehlgeschlagenen Abruf
eines Dokuments, Skripts oder Stylesheets prüfen. Ein
[HTTP-Fehler und ein Transportabbruch](https://playwright.dev/docs/api/class-request)
lösen unterschiedliche Ereignisse aus. Ein fehlendes Skript kann weitere
JavaScript-Fehler verursachen. Die Diagnose behält die Reihenfolge bei
und lässt URL-Parameter und Fehlermeldungen mit möglichen Feldwerten weg.
Den Editor bei Fehlern offen lassen, solange ungespeicherte Eingaben zu
sichern sind. Der Helfer lädt die Seite nie automatisch neu.

Yoast 28.8 löst nach der Analyse in `js/dist/post-edit.js` die Aktion
`yoast.analysis.refresh` aus. `waitForAnalysis()` liest deren Zähler mit
[wp.hooks.didAction()](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-hooks/).
Ein gespeicherter Wert im Feld `yoast_wpseo_content_score` kann von einem
früheren Besuch stammen. Für eine Änderung den aktuellen Zähler unmittelbar
vor der Eingabe erfassen und mit `waitForAnalysis({after: vorher})` auf
einen weiteren Durchlauf warten. Danach das konkrete Ergebnis kontrollieren.
Auch eine andere ausstehende Änderung kann den Zähler erhöhen.

### Sprachangaben in Open Graph

WordPress kann für die Seite `de_CH` melden, während Yoast 28.8 nach dem
Filter `wpseo_locale` für Open Graph auf `de_DE` zurückfällt. HTML und
Schema behalten `de-CH`. Entscheidend ist der einzelne Wert von
`og:locale` im ausgelieferten Seitenkopf.

Nur wenn ein Projekt das regionale Gebiet ausdrücklich benötigt, den
[finalen Presenter](https://developer.yoast.com/customization/apis/metadata-api/)
über `wpseo_og_locale` anpassen. Der [Regressionstest](../tests/yoast-locale-native.php)
zeigt die Einschränkung auf genau ein Gebiet und den beobachteten Ersatzwert.
Vorhandene Sprachfilter behalten Vorrang. Skye registriert keinen globalen
Sprachfilter. Beim Wechsel der Yoast-Version den Generator
`src/generators/open-graph-locale-generator.php` und den Presenter
`src/presenters/open-graph/locale-presenter.php` erneut prüfen.

Für jede betroffene Sprache die Seite als Gast aufrufen. Das HTML-Attribut
`lang`, die Sprachangaben im Schema und den Open-Graph-Wert mit den
[REST-Antworten](https://developer.yoast.com/customization/apis/rest-api/)
vergleichen. Der Test prüft `yoast_head` und `yoast_head_json` der Seite
sowie `html` und `json` von `/yoast/v1/get_head`. Jede Sprache läuft in
einem eigenen PHP-Prozess, damit Yoast keine bereits berechnete Ausgabe
derselben Seite wiederverwendet.

### Social-Bilder nach einem Formatwechsel

Ein gültiger Anhang kann das richtige Bild für `og:image` und `twitter:image`
liefern, obwohl im Classic Editor noch die Adresse einer gelöschten Datei
steht. Vor einer Korrektur beide gespeicherten URLs und IDs mit der
Mediathek und den öffentlich ausgegebenen Bildern vergleichen.

Die [lesende CLI-Prüfung](../tools/testing/yoast-social-images.php)
untersucht genau einen Beitrag. Im Quellcheckout den Pfad zur Installation,
den Benutzer mit Bearbeitungsrecht und die Beitrags-ID einsetzen.
Das Werkzeug gehört zu den Testdateien und ist im Theme-Export nicht enthalten.

```sh
SKYE_IMAGE_CHECK="$PWD/tools/testing/yoast-social-images.php" \
  wp --path=/pfad/zu/wordpress --user=redaktion eval '
    require getenv("SKYE_IMAGE_CHECK");
    echo wp_json_encode( skye_check_yoast_social_images( 123 ) ), PHP_EOL;
  '
```

| Status je Kanal | Bedeutung |
| --- | --- |
| `unset` | Es ist kein eigenes Bild hinterlegt. Die automatische Bildwahl separat prüfen. |
| `current` | URL und lokale Datei stimmen mit Anhang, Bildtyp und Abmessungen überein. |
| `missing-format` | Im selben Verzeichnis fehlt das frühere Format mit identischem Dateistamm. |
| `attachment-unavailable` | Die lokale Bilddatei lässt sich nicht verlässlich lesen oder der Dateityp weicht ab. |
| `dimension-mismatch` | Die Bildgrösse weicht von den gespeicherten Abmessungen ab. |
| `review` | Die Zuordnung ist offen, etwa bei externen URLs, Parametern, eigenem Zuschnitt oder einem vorhandenen zweiten Format. |

Der Vergleich liest die Dateien im [lokalen Upload-Verzeichnis](https://developer.wordpress.org/reference/functions/wp_get_upload_dir/)
und die [Metadaten des Anhangs](https://developer.wordpress.org/reference/functions/wp_get_attachment_metadata/).
Er ruft keine Bild-URL auf und schreibt keine Daten. Auch bei
`missing-format` das Motiv anhand der gesicherten alten Datei prüfen.
Bewusste Auswahlen erhalten. Eine bestätigte Korrektur über die Bildauswahl
in Yoast speichern, den Editor neu öffnen und die öffentliche Ausgabe prüfen.
Der [Test](../tests/yoast-social-images.php) vergleicht die gespeicherten
Felder zusätzlich mit der [Yoast Surfaces API](https://developer.yoast.com/customization/apis/surfaces-api/).

### Gemeinsame Uploads bei mehreren Sprachen

Ein [Sprachfilter für `home_url`](https://developer.wordpress.org/reference/hooks/home_url/)
kann die Startseite unter `/fr/` ausgeben, während beide Sprachen Bilder
aus `/wp-content/uploads/` verwenden. Die CLI prüft den Uploadpfad deshalb
gegen die [WordPress-Option `home`](https://developer.wordpress.org/reference/functions/get_option/)
der aktuellen Website. Ein Unterverzeichnis gehört zur Adresse. Eine Website
unter `/wp/` umfasst beispielsweise keinen benachbarten Pfad `/wp-content/`.

Prüfe pro Sprache die gewählte Anhang-ID und die tatsächlich ausgegebene
Bildadresse. Vergleiche bei einem gemeinsamen Foto den Alternativtext des
jeweiligen Anhangs mit dem Bild im Beitrag und mit `og:image:alt`, falls das
Projekt diesen Wert ausgibt. Die CLI bewertet die Datei. Die sprachliche
Zuordnung des Alternativtexts lässt sich daraus allein nicht ableiten.

### Bildwahl ohne weitere Eingabe

Der [Browsertest](../tests/browser-yoast.cjs) läuft über
[`tests/browser.cjs`](../tests/browser.cjs) mit dem jQuery der isolierten
WordPress-Installation und beiden gebauten Skye-Skripten. Er lässt die
erste Aktualisierung abschliessen und fügt danach eine Zeile ein. Für
Bildfeld und Galerie erwartet er beim Auswählen und beim Entfernen je
einen Aufruf von `pluginReloaded()`. Die Galerie löst dafür zwei unmittelbar
aufeinanderfolgende Änderungen aus. Der Test ersetzt die Yoast-Schnittstelle
und die Quellenwahl durch lokale Gegenstellen.

Für die Prüfung mit Originalplugins eine neue ACF-Zeile anlegen und warten,
bis Yoast die Zeile verarbeitet hat. In der Mediathek ein Bild wählen, das
die Analyse noch nicht kennt. Danach weder tippen noch speichern. Im
Netzwerkprotokoll zuerst prüfen, ob `query-attachments` die gewählte ID in
`query[post__in]` enthält. Der Abruf der Mediathekliste genügt dafür nicht.
Dann die Bild-URL und den Alt-Text in der laufenden Analyse kontrollieren.
Nach dem Entfernen müssen beide verschwinden. Den Ablauf mit einer anderen
Datei in der Galerie wiederholen. Ein manueller Aufruf von `collectData()`
kann die fehlende Aktualisierung selbst auslösen und den Fehler verdecken.

### Dynamische Übersichten

Eine Übersicht kann in Yoast den richtigen Titel und Auszug enthalten, obwohl
das Aufmacherbild fehlt. Deshalb vergleichen die Tests die Bildquelle und den
Alt-Text jeder Karte zusammen mit der verlinkten Überschrift und dem Auszug.
Die [Testdaten](../tests/fixtures/yoast-overview.json) führen Auswahl und
erwartete Reihenfolge getrennt. Die erste sichtbare Karte trägt in diesem
Beispiel das informative Bild. Alle weiteren Bilder haben ausdrücklich
`alt=""`. Ein fehlendes Attribut fällt im Vergleich auf.

Der [PHP-Test](../tests/yoast-overview-native.php) speichert die Auswahl in
WordPress und liest sie nach `clean_post_cache()` erneut. Als Gast rendert er
die [Beitragskarten](../components/posts/element.php). Als Administrator ruft
er `wpseo_pre_analysis_post_content` mit derselben Seite auf. Der Beispielcode
für `skye_yoast_analysis_content` erstellt die Analyse unabhängig vom Template.
Der Test vergleicht zuerst die Karten mit der erwarteten Auswahl und danach
die Analyse mit den Karten. Bei aktivem Yoast SEO prüft er zusätzlich die
Bild-URLs aus `WPSEO_Content_Images::get_images()`.

Der [JavaScript-Test](../tests/yoast-analysis.test.cjs) verwendet dieselben
Fälle vor dem Speichern. Er liest bei jedem `pluginReloaded()` den Inhalt nach
den registrierten Modifikationen und wechselt zwischen Baukasten und Editor.
Der Beitrag des inaktiven Editors, doppelt gesammelte Karten und Formularwerte
dürfen in der Analyse nicht erscheinen.

| Änderung im Test | Erwartete Ausgabe |
| --- | --- |
| Ein Entwurf steht zuerst, ein öffentlicher Beitrag ist zweimal ausgewählt. | Der erste öffentliche Beitrag liefert den Aufmacher und erscheint einmal. |
| Reihenfolge oder Auswahl ändern. | Das informative Bild und sein Alt-Text wechseln mit dem Aufmacher. |
| Bei gleichem Aufmacher eine weitere Karte einfügen. | Die folgenden Links, Texte und Vorschaubilder folgen der neuen Reihenfolge. |
| Nur Entwürfe, private und passwortgeschützte Beiträge auswählen. | Die Übersicht bleibt auch in der Analyse des Administrators leer. |
| Die Auswahl leeren und wieder befüllen. | Der definierte Ersatzbeitrag erscheint nur bei leerer Auswahl. |

Für den Einzellauf die [isolierte WordPress-Installation](testing-setup.md)
mit aktivem Skye und dem aktuellen Build verwenden. `SKYE_SITE_ROOT` zeigt
auf deren WordPress-Verzeichnis. Für den JavaScript-Test die separate
Node-24-Laufzeit der CI verwenden.

```sh
php tests/yoast-overview-native.php
"$SKYE_TEST_NODE" --test tests/yoast-analysis.test.cjs
```

Im Projekt dieselben Schritte mit dem echten Auswahlfeld und dem eigenen
Adapter ausführen. Die öffentliche Seite muss bis zum Speichern den bisherigen
Stand zeigen. Nach dem Speichern den Editor und die öffentliche Seite neu
laden und erneut vergleichen. Welche Bilder informieren und was bei leerer
Auswahl erscheint, bestimmt das Projekt.

Bei doppelten Bildmeldungen die aktuelle Anhang-ID, den im Classic Editor
tatsächlich angezeigten Zuschnitt und die Originalquelle im aktiven Inhalt
vergleichen. Nur eine so belegte zusätzliche Editorvorschau darf entfallen.
Auch einen Bildwechsel vor dem Speichern prüfen. Bewusst wiederholte Bilder
und unterschiedliche Bilder mit demselben Alt-Text bleiben erhalten.
Skye entfernt keine Bilder anhand eines Dateinamens oder einer festen Breite.

## Quellen

Am 8. November 2026 wurden die
[öffentliche Yoast-Analyse-API](https://developer.yoast.com/customization/yoast-seo/adding-custom-data-analysis/)
und die unveränderten Originalquellen Yoast 28.8 sowie ACF Content Analysis 3.2
gelesen. Relevant sind `inc/class-wpseo-content-images.php`, der native
`_applyModifications()`-Aufruf, im Add-on `inc/assets.php`,
`js/src/app.js`, `js/src/collect/collect.js` und
`inc/configuration/configuration.php`. Der letzte Name dokumentiert den
öffentlichen `Yoast\\WP\\ACF\\blacklist_name`-Filter nach Leafnamen; Skye setzt ihn
absichtlich nicht. Core-Verträge:
[Post-Sichtbarkeit](https://developer.wordpress.org/reference/functions/is_post_publicly_viewable/),
[Objektberechtigung](https://developer.wordpress.org/reference/functions/current_user_can/),
[Script-Registrierung](https://developer.wordpress.org/reference/functions/wp_register_script/)
und [Script-Abhängigkeiten](https://developer.wordpress.org/reference/functions/wp_enqueue_script/).

Für die Übersicht sind die Reihenfolge der [Beitragsabfrage](https://developer.wordpress.org/reference/functions/get_posts/),
die [Bildattribute](https://developer.wordpress.org/reference/functions/wp_get_attachment_image/)
und die Unterscheidung zwischen [fehlendem und leerem Attribut](https://developer.wordpress.org/reference/classes/wp_html_tag_processor/get_attribute/)
massgeblich. Den lokalen Lauf mit Originalplugins beschreibt der
[Prüfnachweis](testing.md#yoast-und-dynamische-übersichten).
