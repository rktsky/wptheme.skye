# Tatsächlicher Prüfnachweis

## Gemeinsame Abnahme auf WordPress 7.2

Am 26.12.2026 wurde der Quellstand `17781d6` ausgehend von `4667d56`
lokal geprüft. Die isolierten [Testinstallationen](testing-setup.md)
liefen mit PHP 8.3.37 und SQLite Database Integration 3.1.3. Die
[Browserprüfungen](../tests/browser.cjs) liefen mit Playwright 1.64.1
unter Linux. Die Zahlen in der Tabelle sind die gemeldeten Prüfpunkte
je Testprogramm. Die Spalten beziehen sich auf WordPress 7.2,
ausser wo eine andere Version angegeben ist.

| Browser | Seiten und Navigation | Critical CSS | Branding | Branding auf 6.8.12 |
| --- | ---: | ---: | ---: | ---: |
| Chromium 156.0.8078.80 | 420 | 43 | 150 | 156 |
| WebKit 27.2 | 420 | 43 | 150 | 156 |
| Firefox 157.0 | 405 | 43 | 150 | 156 |

### Sichtbare und bedienbare Zustände

- Die [Navigation](mobile-navigation.md#navigation-beim-ändern-der-ansichtsbreite)
  verlor beim schnellen Wechsel von 1200 auf 1199 CSS-Pixel in WebKit
  die erste Aktivierung. Eine lokale Aufzeichnung zeigte den Klick vor
  dem Wechsel der registrierten Medienabfrage. Nach der Korrektur öffnete
  sich das Menü in 30 Wiederholungen mit dem ersten Enter auf 7.1.4.
  Auf 7.2 erreichten alle drei Browser nach dem Breitenwechsel auch
  ohne JavaScript die Unterseite. Der Test am Seitenende verwendet eine
  eigens gesetzte Sticky-Kopfzeile bei 100 und 200 Prozent Schriftgrösse.
  Touch wird nur in Chromium und WebKit emuliert.
- Im Testprojekt wechselte die Akzentfarbe auf `#09284f`. Die bisherige
  Backendquelle lieferte weiterhin `#3b9280`. Der Build übernimmt jetzt
  die [Frontendpalette](backend-branding.md#farbquelle-und-build). Bei
  bedingter Neudefinition blieb das letzte gültige Manifest erhalten.
  Der Browser glich alle vier Rollen bei 320, 390, 768 und 1440 CSS-Pixeln
  mit dem Manifest ab. Bei 390 und 1440 Pixeln lief der Vergleich
  zusätzlich vor und nach dem Laden des vollständigen CSS.
- Die Anmeldeformulare luden das Testlogo oder zeigten den Websitenamen.
  Es wurde keine Passwortanforderung abgesendet. In der nachgebildeten
  Werkzeugleiste blieb beim Schema Modern das SVG im Tastaturfokus
  anfangs fast weiss auf hellem Grund. Es folgt nun dem geprüften Textton.
  Auf 6.8.12 fehlte in der CLI-Vorbereitung die Registrierung aus `admin_init`.
  Nach dem Aufruf von [`register_admin_color_schemes()`](https://developer.wordpress.org/reference/functions/register_admin_color_schemes/)
  blieben die PHP-Protokolle der Browserinstallationen leer.

### WordPress und Plugins

Auf 6.8.12, 7.1.4 und 7.2 bestanden je 26 PHP-Prozesse. Dazu zählten
295 Prüfungen der statischen CSS-Auslieferung und 68 zu Critical CSS.
Änderte ein Plugin die Zieladresse schon in `style_loader_src`, konnte
Skye zuvor die ursprüngliche Datei einbetten oder die Ersatzdatei
vorladen. Beide Fälle erhalten jetzt den [gefilterten Link](website-delivery.md).
Die Gegenproben umfassen geänderte Medienbedingungen und Versionen sowie
die festgelegte CDN-Zuordnung.

Auf 7.2 bestanden die sechs Sidebar-Prüfungen und 44 Prüfungen ohne
aktives Classic-Editor-Plugin. Nach Aktivierung von Classic Editor 1.7.0
mit abweichenden Einstellungen bestanden 46 Prüfungen. Der
[Updatewächter](../tools/update-guard/README.md) durchlief 193 Prüfungen
mit WP-CLI 2.12.0 und einem synthetischen Plugin. Die zwei normalen
Updatemeldungen blieben im Protokoll sichtbar. Die vom Test ermittelten
Prüfsummen des WordPress-Kerns blieben unverändert.

Yoast SEO 28.8 bestand auf 7.2 die Bildprüfung, sechs Sprachfälle und
sieben gespeicherte Übersichten. Chromium öffnete zwei Seiten im Classic
Editor pro Cachemodus und wartete auf Yoasts eigene Analyse. In den
Vorläufen mit 7.1.4 gab es je einen Timeout beim Login und beim Aufruf des
Editors. Der unveränderte Test bestand anschliessend auf 7.1.4 und 7.2.
Die Ursache der beiden Timeouts blieb offen.

In einer separaten Installation mit WordPress 7.2, Polylang 3.9.3 und
Yoast SEO 28.8 wurde der [Bildtest](../tests/yoast-social-images.php)
mit einem französischen Aufruf nach dem Permalinkwechsel wiederholt.
Für den zusätzlichen lokalen Versuch war die Prüffunktion über
`pll_home_url_white_list` als Verbraucher eingetragen. Im neuen Request
lieferte Polylang `/fr/`. Die Uploads blieben unter `/wp-content/`.
Der native Bildtag behielt den Alternativtext des Anhangs. Das entfernte
PNG ergab `missing-format` für Open Graph, das aktuelle GIF `current`
für Twitter. Dieser Zusatzversuch gehört nicht zur CI. Die Bildmotive
und die Ausgabe von `og:image:alt` sind je Projekt zu prüfen.

Der [Polylang-Vergleich](testing-setup.md#wordpress-mit-polylang) auf 7.2
bestätigte bei unveränderter Menüausgabe 18 SQL-Abfragen im regulären
Lauf und acht nach frühem Vorladen. Die reine ID-Abfrage stieg dagegen
von einer auf drei Abfragen. Deshalb aktiviert Skye das Vorladen nicht
pauschal.

### Build und Prüfkonfiguration

Node 14.21.3 und npm 6.14.18 erzeugten 31 Assets. Die 59 Tests unter
Node 24.24.0 bestanden in der Reihenfolge des Workflows. In einem ersten
parallelen Lauf überschritt die Watch-Prüfung ihr Zeitlimit. Sie bestand
einzeln und in der regulären Reihenfolge ohne längeres Zeitlimit.
Der [Export](release.md#lokaler-export) verweigerte ein älteres, formal
gültiges Manifest mit abweichender Primärfarbe.

Architekturprüfung und PHP-Lint erfassten 133 Dateien. PHP-CS-Fixer
3.95.27 prüfte die 132 Dateien seiner regulären Auswahl und separat die
ausgelassene Punktdatei `.php-cs-fixer.dist.php`. Beide Läufe meldeten
keinen Korrekturbedarf. Der Hinweis zum fehlenden Composer-Manifest im
Theme-Stamm blieb sichtbar. Die Werkzeuge verwenden ihr eigenes Manifest
unter `tools/coding-standards/`. Es kamen keine Unterdrückungen hinzu.
Die Assetprüfung erfasste 30 JavaScript- und 18 Stylesheet-Quellen.

`actionlint` 1.7.11 und `bash -n` prüften die Workflowdatei und ihre
Shellschritte. Das Setup lehnte `latest`, Yoast 28.8 mit WordPress 6.8.12
und die Wiederverwendung des 7.1.4-Verzeichnisses für 7.2 ab.
Die lokale Prüfung umfasst keine GitHub-Actions-Läufe, PHP 8.4 oder 8.5,
physischen Mobilgeräte oder Kundeninstallationen.

## Crawler und Formulartexte

Am 26.12.2026 bestanden die 48 [Offlineprüfungen](../tools/test-audit-crawlers.py)
mit Python 3.9.6, 3.10.18, 3.14.8 und 3.15.0. Der Test für abgewiesene
Weiterleitungen übergibt einen lesbaren Antwortstrom und kontrolliert
dessen Schliessung. Unter 3.9.6 fehlte dieser Strom beim Schliessen des
ursprünglichen Testfehlers. Die Weiterleitungsregeln blieben unverändert.

Auf einer isolierten WordPress-7.1.4-Installation mit PHP 8.3.37 und
Gravity Forms 3.3.0 erzeugte ein [temporäres Formular](https://docs.gravityforms.com/creating-forms-with-the-gfapi/)
sechs HTML-Ausgaben. Beim ersten CLI-Versuch fehlte `HTTP_HOST`. Gravity Forms
meldete dafür einen leeren Pfad bei `basename()`. Mit vollständiger lokaler
Request-Adresse liefen alle sechs Ausgaben ohne Meldung. Das Originalplugin
blieb unverändert. Es wurde kein Formular abgesendet.

In Chrome 159.0.8154.113 auf macOS 14.8.3 bei deaktiviertem JavaScript war
der Honeypot ohne Styles sichtbar. Mit `gravity-forms-theme-foundation.min.css`
hatten Feldhülle und Eingabe in allen sechs Ausgaben bei 390 und 1440 CSS-Pixeln
keine Anzeigefläche. Das normale Label blieb sichtbar. Die Messung gilt
für diese lokale Einbettung.

Der [Crawler](crawler-audit.md#rohtext-und-redaktioneller-vergleich) las die
Ausgaben über Loopback mit seinen sechs Profilen. Der Rohvergleich erkannte
in allen Versuchen Unterschiede. Mit der bestätigten Feld-ID stimmten die
redaktionellen Texte überein. Ohne diese Angabe oder nach Änderung eines
regulären Labels wichen sie ab. Ein nur für Googlebot gesetzter
`index`-Header bei allgemeinem `noindex` führte genau für dieses Profil
zum Fehler und zum Endstatus 1. Die CI ruft nur die Offlineprüfungen auf.
Der lokale HTTP-Vergleich mit Originalausgaben lief separat.

## Archivlink und gespeicherte Regeln

Am 26.12.2026 erzeugte WordPress 7.1.4 auf einer isolierten SQLite-Installation
für einen neu registrierten Testinhaltstyp den Archivlink `/fr/exemples/`.
Bei WP-CLI 2.12.0 zeigte der erste Treffer von `wp rewrite list --match=fr/exemples/`
auf `pagename`. Die im Speicher erzeugten Regeln führten bereits zu
`post_type=skye_sample`. Die gespeicherte Option blieb im Probelauf unverändert.
Nach einmaligem `wp rewrite flush` ergaben die Regelliste und
[`WP::parse_request()`](https://developer.wordpress.org/reference/classes/wp/parse_request/)
den erwarteten Inhaltstyp. Der Test verwendete einen festen Sprachpfad.
Die [Abnahme der tatsächlichen Übersetzungen und Zugriffsrechte](seo-acceptance.md#übersetzte-archive)
erfolgt im Projekt.

## Gemeinsame Social-Bilder auf übersetzten Seiten

Am 26.12.2026 scheiterte die [Bildprüfung](../tests/yoast-social-images.php)
ausgehend von `e8bf575` auf WordPress 7.1.4 mit Yoast SEO 28.8. Sobald ein
[Filter](https://developer.wordpress.org/reference/hooks/home_url/) die Startseite
unter `/fr/` ausgab, lieferte die Prüfung für beide Kanäle `review`.
Mit der [konfigurierten Website-Adresse](yoast-analysis.md#gemeinsame-uploads-bei-mehreren-sprachen)
blieb das fehlende PNG für Open Graph als `missing-format` erkennbar. Das
aktuelle GIF für Twitter behielt `current`. Der Rückwechsel gelang. Fremde
Hosts, unvollständige Adressen und der benachbarte Pfad `/wp/` ergaben `review`.

Die Konfiguration wechselte nur für die Prüfung über [`pre_option_home`](https://developer.wordpress.org/reference/hooks/pre_option_option/).
Der Test bildet den Sprachfilter in WordPress nach. Die Zuordnung von
Übersetzungen in Polylang und projektspezifische Alt-Texte bleiben Teil der
Projektabnahme. Auf den isolierten SQLite-Installationen bestanden mit PHP
8.3.37 je 25 Prüfprozesse für WordPress 6.8.12 und 7.1.4 ohne Yoast. Mit
Yoast 28.8 auf 7.1.4 bestanden zusätzlich die Bild-, Sprach- und Übersichtstests.
Die [PHP-Vorgaben](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/)
und die [Dokumentationsregeln](https://developer.wordpress.org/coding-standards/inline-documentation-standards/php/)
gelten auch für die Testfilter.

## Editorcache und Yoast

Am 24.12.2026 lief die [Editorprüfung](yoast-analysis.md#editor-mit-und-ohne-http-cache)
auf Basis von Skye 3.6.1 (`30bb3b4`). Das Theme liefert dieselben Skripte und
Styles aus. Die Änderungen betreffen die Testumgebung und die Abnahme.

### Abrufe im Browser

Der [Test mit zwei lokalen HTTP-Ursprüngen](../tests/browser-editor.cjs)
zählt die Abrufe des gebauten Skye-Analyseskripts am Server. Er lädt
jQuery und `wp.hooks` aus WordPress und ersetzt Yoast durch eine Testfunktion,
die bei einem manuellen Aufruf von `collectData()` einen Fehler auslöst.

| Aufruf | Mit Cache | Ohne Cache |
| --- | ---: | ---: |
| Erster Tab | 1 | 1 |
| Zweiter Tab, gleiche Version | 0 | 1 |
| Geänderte Versionsnummer | 1 | 1 |
| Zwei parallele Tabs mit der ersten Version | 0 | 2 |
| Fremder Ursprung, direkt und über Weiterleitung | 0 | 0 |

Ein HTTP 404 für Skript und Stylesheet, ein Verbindungsabbruch vor den
HTTP-Headern und der nachfolgende JavaScript-Fehler blieben unterscheidbar.
Ein weiterer 404 beendete die bereits wartende Prüfung. Mit gespeichertem
Score, aber ohne abgeschlossene Analyse lief die Wartezeit ab. Der lokale Server
schloss dafür die Verbindung vor der Antwort. Ein HTTP/2-GOAWAY wurde
nicht erzeugt.

Der Ablauf bestand dreimal unter Linux mit Chromium 156.0.8078.80 und
zusätzlich auf macOS mit Chrome 159.0.8154.113 und Chromium 156.0.8078.4.
Die vorhandenen Tests `browser.cjs` und `browser-critical.cjs` bestanden
unter Linux auch in Firefox 157.0 und WebKit 27.2. Die CDP-Prüfung selbst
läuft ausschliesslich in Chromium-basierten Browsern.

### Originalplugins

In einer [frischen Installation](testing-setup.md#wordpress-mit-yoast-seo)
mit WordPress 7.1.4, PHP 8.3.37 und SQLite Database Integration 3.1.3
leitete Yoast SEO 28.8 den ersten Admin-Aufruf auf seine Willkommensseite
um. Der [Browsertest](../tests/browser-yoast-native.cjs) öffnet deshalb
zuerst das Dashboard. Er prüft anschliessend die Beitrags-ID und wartet
pro Seite auf Yoasts eigene Analyse. Unter Linux mit Playwright 1.64.1
und Chromium wurden beide Seiten mit und ohne Cache analysiert.
`post-edit.js` kam nur beim zweiten Aufruf im normalen Lauf aus dem
Cache. Wiederholung und Neuinstallation bestanden ohne PHP-Diagnosen.
Alle 1’949 installierten Yoast-Dateien stimmten mit dem Originalarchiv
überein.

In einer separaten lokalen Installation mit Classic Editor 1.7.0,
ACF PRO 6.8.12, ACF Content Analysis for Yoast SEO 3.2 und Yoast SEO 28.8
setzte der Testserver für versionierte Core- und Plugin-Skripte eine
Cache-Dauer von zehn Minuten. Chrome 159 bezog im zweiten Tab alle
149 gemessenen Skripte aus dem Cache. Im Belastungstest übertrug er
alle erneut. Die Zahl gilt für diese Installation. In beiden Läufen
lösten Bildwahl und Galerie ohne weitere Eingabe den Abruf der Anhangsdaten
aus. Bild-URL und Alt-Text erschienen und verschwanden nach dem Entfernen.
Die CI benötigt keine ACF-Lizenz.

### Sprache und Social-Bilder

Bei `de_CH` fiel Yoast 28.8 auf `de_DE` zurück. Die beispielhafte Korrektur
am finalen Presenter lieferte `de_CH`. Bei einer expliziten
Vorgabe über `wpseo_locale` oder `wpseo_og_locale` blieb `de_DE` erhalten.
Auch der native Ersatzwert für `de_AT` und die englische Variante `en_GB`
blieben unverändert. Pro Fall stimmten der Seitenkopf, die
[internen REST-Aufrufe](https://developer.wordpress.org/reference/functions/rest_do_request/)
und die erwartete Schemasprache überein. Der Test liest die Tags
über den [HTML Tag Processor](https://developer.wordpress.org/reference/classes/wp_html_tag_processor/).

Im Classic Editor verwiesen beide Bildfelder noch auf eine fehlende
JPG-Datei. Der öffentliche Seitenkopf lieferte über die gespeicherte ID
bereits das WebP mit 800 × 450 Pixeln. Die
[CLI-Prüfung](yoast-analysis.md#social-bilder-nach-einem-formatwechsel)
meldete zweimal `missing-format`. WP-CLI 2.12.0 meldete auf einer Seite
ohne eigene Auswahl zweimal `unset`. Die automatisierte Regression
vergleicht zwei Formate desselben Motivs. Sie prüft auch andere Zuschnitte,
externe URLs, abweichende Abmessungen, eine fehlende Originaldatei und
den Zugriff ohne Bearbeitungsrecht.

Massgeblich sind Yoasts `inc/class-wpseo-meta.php` und
`src/builders/indexable-social-image-trait.php`. Die Bild-ID muss wie im
[gespeicherten Feld](https://developer.wordpress.org/reference/functions/get_post_meta/)
als Zeichenkette vorliegen. Die Prüfung gleicht die
[Anhangs-URL](https://developer.wordpress.org/reference/functions/wp_get_attachment_url/)
mit der [lokalen Datei](https://developer.wordpress.org/reference/functions/get_attached_file/)
und den [Abmessungen](https://developer.wordpress.org/reference/functions/wp_getimagesize/) ab.

### Prüfkonfiguration

Mit Node 14.21.3 liefen Build und Watch. Unter Node 24.24.0 bestanden
58 Tests. Auf WordPress 6.8.12 und 7.1.4 liefen mit PHP 8.3.37 je 25
Testprozesse ohne Yoast. Mit `--require-yoast` scheiterte der Aufruf
ohne Plugin wie vorgesehen. Mit dem Originalplugin bestanden auch die
sieben Auswahlfälle der dynamischen Übersicht.

Die Architekturprüfung meldete bei 128 Dateien keinen Befund. Der
Formatter schlug bei 127 PHP-Dateien keine Änderungen vor. Die Regeln
und Ausschlüsse blieben unverändert. Die neuen Testdateien enthalten
keine zusätzlichen Unterdrückungen. Der Build exportiert weder die
Prüfwerkzeuge noch die Testplugins.

## Sprachauflösung mit Polylang

Am 26.12.2026 lieferte der [lokale Vergleich](testing-setup.md#wordpress-mit-polylang)
auf `3ba43c1` für WordPress 6.8.12 und 7.1.4 dieselben Werte. Jeder Aufruf
lief in einem eigenen PHP-CLI-Prozess mit PHP 8.3.37, SQLite Database
Integration 3.1.3 und Polylang 3.9.3. Alle 544 Dateien des Plugins stimmten
mit den [veröffentlichten Prüfsummen](https://downloads.wordpress.org/plugin-checksums/polylang/3.9.3.json)
überein.

| SQL-Abfragen im gemessenen Abschnitt | Ohne Vorladen | Früh vorgeladen | In `pre_get_posts` vorgeladen |
| --- | ---: | ---: | ---: |
| Sechs englische Seiten, Sprache Englisch | 15 | 5 | 15 |
| Dieselbe Auswahl, Sprache Französisch | 17 | 7 | 17 |
| Menü mit sechs Zielen, je Sprache | 18 | 8 | – |
| Nur IDs, Sprache explizit gesetzt, je Sprache | 1 | 3 | – |

Der [WordPress-Zähler](https://developer.wordpress.org/reference/functions/get_num_queries/)
umfasst das Vorladen und die sekundäre Abfrage bzw. den Menüaufruf.
Die Hauptabfrage und die anschliessende Kontrolle der Links liegen ausserhalb
dieses Abschnitts. Polylang registrierte die automatische Übersetzung im
getesteten Frontend erst bei [`template_redirect`](https://developer.wordpress.org/reference/hooks/template_redirect/).
Der [Test](../tests/fixtures/polylang.php) löst diesen Schritt vor der Messung aus.

Über [`get_terms_args`](https://developer.wordpress.org/reference/hooks/get_terms_args/)
waren beim Parsen sechs einzelne Zugriffe auf die Beziehungen der Quellseiten
sichtbar. Bei frühem Vorladen entfielen sie. Im Menü trat ein gemeinsamer
Zugriff an die Stelle der sechs Einzelzugriffe. Die geordneten Seiten-IDs,
alle Linkziele und die vollständige HTML-Ausgabe des jeweils vorgegebenen
Menüs blieben gleich. Eine automatische Zuordnung der Menüs zu Sprachen
war nicht Teil des Versuchs.

Auf beiden WordPress-Versionen bestanden je 26 PHP-Testprozesse. Der
[Menütest ohne Plugin](../tests/menu-terms-native.php) prüft beim ersten
[`page_link`](https://developer.wordpress.org/reference/hooks/page_link/)
auch [leere Beziehungen](https://developer.wordpress.org/reference/functions/get_object_term_cache/),
fehlende Seiten im Cache und passwortgeschützte Ziele. Nach einem Abbruch
blieb kein eigener Menüfilter registriert. In getrennten Gegenproben
erkannte die Prüfung den fehlenden Menüfilter, die entfernte Passwortprüfung,
die fehlende Filterbereinigung und den ausgefallenen späten Hook.

Die lokalen Prozesse nutzten den WordPress-Objektcache innerhalb der
Anfrage. Es gab keinen externen Objektcache und keinen Seiten-Cache.
PHP-FPM, Redis, Browserbedienung und Speed Index gehören zur
[Abnahme im Projekt](performance.md#sprachauflösung-bei-verknüpften-seiten-und-menüs).

## Yoast nach der Bildwahl im Seitenbaukasten

Am 24.12.2026 blieb auf dem Stand `43800c2` der Abruf der Anhangsdaten
aus, wenn die erste Analyse einer neuen Zeile bereits abgeschlossen war.
Bei schneller Bildwahl konnte die noch ausstehende Analyse der Zeile das
Bild zufällig mitnehmen. Der [Browsertest](../tests/browser-yoast.cjs)
meldete mit dem alten Skript beim Auswählen des ersten Bilds keinen Aufruf
von `pluginReloaded()`.

Mit der Korrektur bestand der Test in Chrome 159.0.8154.113, Firefox 153.0
und WebKit 26.4 auf macOS. Er verwendet jQuery 3.7.1 aus WordPress 7.1.4.
Änderungen in Kopiervorlagen, ausserhalb des Baukastens, bei aktivem
Standardeditor sowie bei einem fehlerhaften oder ausgetauschten
Quellencontroller lösten keine Aktualisierung aus.

Für die [Prüfung mit Originalplugins](yoast-analysis.md#bildwahl-ohne-weitere-eingabe)
lief der Classic Editor 1.7.0 in Chrome auf WordPress 7.1.4 mit ACF PRO
6.8.12, Yoast SEO 28.8 und ACF Content Analysis for Yoast SEO 3.2.
Im neu eingefügten Element lösten das Bildfeld und die Galerie je einen
Abruf für die gewählte Anhang-ID aus. Eine nachgelagerte Yoast-Modifikation
zeigte die URL und den Alt-Text der jeweiligen Datei. Beim Entfernen
verschwanden beide Angaben. Während der Prüfung gab es keine Texteingabe,
keinen Speicheraufruf und keinen manuellen Aufruf von `collectData()`.

Unter Linux lief `tests/browser.cjs` lokal mit Playwright 1.64.1 in
Chromium 156.0.8078.80, Firefox 157.0 und WebKit 27.2 vollständig durch.
Auf dem Mac bestand der gesamte Lauf in Chrome und Firefox. WebKit 26.4
übersprang dort nach dem bestandenen Medientest beim ersten Tab den
Sprunglink. Dasselbe Verhalten zeigte eine HTML-Seite mit einem Link und
einem Button ohne Skye. Auf beiden Seiten erreichte die Tastenkombination
Option und Tab den Link. Enter setzte den Fokus auf den Hauptinhalt.
Die Tastaturprüfung blieb unverändert.

Mit Node 14.21.3 liefen Build und Watch. Unter Node 24.24.0 bestanden alle
58 JavaScript-Tests. Auf WordPress 6.8.12 und 7.1.4 bestanden mit PHP 8.3.37
jeweils alle 23 PHP-Testprozesse.

Die [Ereignisdelegation in jQuery](https://api.jquery.com/on/) erfasst
nachträglich eingefügte Felder. Für die [ACF-Ereignisse](https://www.advancedcustomfields.com/resources/javascript-api/)
und die [Yoast-Analyse](https://developer.yoast.com/customization/yoast-seo/adding-custom-data-analysis/)
wurden im unveränderten Add-on die Ereignisbehandlung in `js/src/app.js`
und der Anhangsabruf in `js/src/cache/cache.attachments.js` geprüft.

## Yoast und dynamische Übersichten

Am 24.12.2026 bestanden die [sieben Auswahlfälle](yoast-analysis.md#dynamische-übersichten)
mit WordPress 6.8.12 und 7.1.4, PHP 8.3.37 und SQLite Database Integration 3.1.3.
Auf beiden Installationen liefen alle 23 PHP-Testprozesse durch. Die Fälle
verwenden gespeicherte Beziehungen und echte Beitragsbilder. Jeder Testlauf
entfernt die selbst angelegten Beiträge, Anhänge und Dateien. Mit Yoast SEO
28.8 auf WordPress 7.1.4 lieferte auch die originale Bildsuche für alle sieben
Auswahlen die erwarteten URLs in der richtigen Reihenfolge.

Mit Node 24.24.0 bestanden 58 Tests, davon 15 für die Yoast-Anbindung.
Der zusätzliche Bildtest behielt im Analyseinhalt zwei absichtliche Verwendungen
desselben Bilds und ein weiteres Bild mit gleichem Alt-Text. Build und Watch
liefen separat mit Node 14.21.3. Die PHP-Prüfung erfasste 124 Dateien für
Syntax und Architektur. Der Formatter prüfte 123 Dateien ohne Änderungsvorschlag.
Die Prüfregeln und Ausschlüsse blieben unverändert.

Für die Gegenprobe fehlte in einer temporären Kopie nur das Aufmacherbild
der Analyse. Der PHP-Test meldete bereits beim ersten Element die Überschrift
anstelle des Bilds. Der JavaScript-Test erkannte denselben Fehler vor dem
Speichern. Auch eine doppelte Ausgabe, ein übernommener Formularwert, eine
falsche Reihenfolge, ein fehlender Ersatzbeitrag und ein befülltes Alt-Attribut
einer dekorativen Vorschau führten zum erwarteten Fehler.

Zusätzlich lief der Classic Editor 1.7.0 in Chrome 159.0.8154.113 auf macOS
mit WordPress 7.1.4, ACF PRO 6.8.12, Yoast SEO 28.8 und ACF Content Analysis
3.2. Ein lokales Testlayout enthielt ein [ACF-Beziehungsfeld](https://www.advancedcustomfields.com/resources/relationship/).
Eine nachgelagerte Yoast-Modifikation las den Inhalt unverändert aus. Im Editor
bei 1440 × 950 CSS-Pixeln änderte sich der Aufmacher schon beim Umsortieren.
Die öffentliche Seite im separaten Gastfenster bei 390 × 844 CSS-Pixeln
behielt bis zum Speichern den bisherigen Stand. Nach dem Neuladen stimmten
Karten und Analyse auch bei geänderter Auswahl, leerer Liste mit Ersatzbeitrag,
ausschliesslich geschützten oder unveröffentlichten Zielen und erneuter
Auswahl überein. Der Wechsel zum Standardeditor und zurück zeigte jeweils
nur die aktive Quelle.

Dieser Browserlauf war eine separate lokale Prüfung. Die automatisierten
Tests verwenden die WordPress-Hooks und eine JavaScript-Gegenstelle für
Yoast. Sie benötigen keine zusätzlichen Plugins. Das Testlayout und seine
Feldzuordnung gehören nicht zum Theme. Die Bewertung einzelner SEO-Meldungen
und die Bildwahl eines Kundenprojekts waren nicht Gegenstand der Prüfung.

Für den Testaufbau gelten die WordPress-Vorgaben für
[PHP](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/)
und [DocBlocks](https://developer.wordpress.org/coding-standards/inline-documentation-standards/php/).
Die Auswahl wird über [Beitragsmetadaten](https://developer.wordpress.org/reference/functions/update_post_meta/)
gespeichert. Die Zuordnung der [Beitragsbilder](https://developer.wordpress.org/reference/functions/set_post_thumbnail/)
und die [Bereinigung der Anhänge](https://developer.wordpress.org/reference/functions/wp_delete_attachment/)
laufen über Core. Der Browser las die Ausgabe über die
[öffentliche Yoast-Schnittstelle](https://developer.yoast.com/customization/yoast-seo/adding-custom-data-analysis/).

## Projektstart und Wechsel der Website · 23.12.2026

Der [Projektstarter](project-start.md) erzeugte aus dem annotierten Tag
`v3.5.2` (Commit `bf6e0683a3eccdfaa7e5c7ba7befc115f67bd34d`) das lokale
Testprojekt `wptheme.river` in Version `0.1.0`. Der Fork hatte kein Remote.
Im Lockfile änderten sich nur Name und Version. Der Build erstellte 31 Assets.
Das installierbare Paket aus dem Testcommit enthielt 122 inventarisierte
Dateien. Die Projektabnahme unter `docs/` blieb im Quellrepository.

Auf WordPress 6.8.12 und 7.1.4 wurde dieser Export unter seinem eigenen
Verzeichnisnamen aktiviert. In einem neuen Request kam das Stylesheet aus
`wptheme.river/dist/`. Für die Sprachprüfung erhielt die isolierte Installation
zusätzlich einen eigens erzeugten Katalog `lang/de_CH.mo`. Der Titel der
404-Seite lautete über die Domain `wptheme-river` «Seite nicht gefunden».
Anschliessend war wieder das ursprüngliche Testtheme aktiv.

Die [Regression zum Projektstart](../tests/project-start.php) verwendet ein
temporäres Git-Repository. Sie prüft unter anderem den Unterschied zwischen
Tag und neuerem Branch mit gleicher Version, unveränderte Hook-Namen,
vorhandene Ziele, flache Klone und einen fehlenden oder aufgehobenen
Exportausschluss. Die [Architekturtests](../tests/architecture.php) prüfen
in 16 Fällen unter anderem falsche und fehlende Registrierungen,
mehrdeutige Header und übrig gebliebene Skye-Domains nach einer Übernahme.

Beide Core-Versionen bestanden mit PHP 8.3.37 je 22 isolierte PHP-Prozesse.
Davon entfielen 40 Einzelprüfungen auf Assets, 279 auf die statische
Auslieferung und 606 auf die Medienpipeline. Die Tests zum
[Kontextwechsel](website-delivery.md) enthalten den Wechsel der Website und
die Rückkehr mittels Core-API sowie gefilterte URLs. Die SQLite-Websites
bestanden zusätzlich je sechs Sidebar- und 44 Integrationsprüfungen ohne
separates Classic-Editor-Plugin.

Build und Watch liefen lokal mit Node 14.21.3 und npm 6.14.18. Die
Testlaufzeit Node 24.24.0 meldete 56 bestandene Tests, davon neun zum
Export. Die 37 Offline-Tests des Crawler-Prüfers bestanden. Die lokalen
Nachweise umfassen keine GitHub-Actions-Matrix, kein CentOS-7-System,
kein eingerichtetes Multisite-Netzwerk, kein externes CDN und keine
Kundeninstallation.

## Schriftdateien und Zeichenbereiche

Am 26.12.2026 baute der [reguläre Build-Test](../tests/build.test.mjs)
in einer temporären Kopie zwei unveränderte WOFF2-Dateien aus Font Awesome
Free 6.7.2 als lokale Projektschrift ein. Jede Datei erhielt einen eigenen
Zeichenbereich. In Haupt-, Mobile- und Critical-CSS stimmten die Bereiche
und die aus den Originalbytes berechneten Dateinamen überein. Das Manifest
enthielt keinen zusätzlichen Preload. Mit versuchsweise entfernten
`unicode-range`-Angaben im Critical CSS schlug der Test erwartungsgemäss fehl.

Der Compiler und der Watch-Prozess liefen unter Node 14.21.3. Unter Node
24.24.0 bestanden alle 58 Node-Tests einschliesslich des Release-Exports.
Die Syntaxprüfung erfasste 29 JavaScript-Dateien. Die Prüfung der Zeilenenden
erfasste zusätzlich 18 Style-Dateien. Die Build-Abhängigkeiten blieben gleich.

Für den separaten Browservergleich bestätigte FontTools 4.69.1, dass
U+202F und U+21A9 in beiden Testdateien fehlen. Zwei lokale Builds unterschieden
sich nur durch die zusätzliche Angabe dieser Zeichen beim Schriftschnitt
Solid. Pro Zeichen und Variante wurde eine neue Seite mit leerem Browsercache
bei 390 CSS-Pixeln geladen. Die Seite nutzte das erzeugte Hauptstylesheet.
Der lokale HTTP-Server zählte die Schriftabrufe.

| Prüftext | Mit zusätzlicher Angabe | Mit geprüftem Bereich |
| --- | --- | --- |
| Schmales geschütztes Leerzeichen U+202F | Solid | Kein Schriftabruf |
| Rücksprungpfeil U+21A9 | Solid | Kein Schriftabruf |
| Sonne U+2600 | Regular | Regular |
| Pfeil U+2192 | Solid | Solid |

Chrome 159.0.8154.113 auf macOS 14.8.3 und Chromium 156.0.8078.80,
Firefox 157.0 sowie WebKit 27.2 unter Linux lieferten diese Ergebnisse.
Innerhalb jedes Browsers waren die Textmasse und die Prüfsummen der
Bildschirmaufnahmen je Zeichen identisch. Chrome verwendete für U+202F
in beiden Fällen Helvetica und für U+21A9 Lucida Grande. Diese Messung
gilt für die Testdateien. Die [Zeichenabdeckung im Projekt](performance.md#zeichenabdeckung-lokaler-schriften)
hängt von den dort eingesetzten Schriften und Inhalten ab.

## Komponentenkontext und Skript-Reihenfolge · 23.12.2026

Der bisherige Loader scheitert am neuen Linktest. Der Aufruf mit `name`
als Kontextschlüssel gibt den Komponentenpfad statt der Beschriftung aus.
Der korrigierte Loader lässt diese Ausgabe aus. Der positive Test prüft die
HTML-escaped Beschriftung zusammen mit dem Linkziel im tatsächlich gerenderten
Kindtheme-Override. Die Core-Suite bestanden mit und ohne ACF-Testfixture
je 98 Prüfungen. Die neun Architekturtests decken auch benannte Argumente und
statisch auswertbare Array-Spreads ab.

Ein lokaler Browserlauf in Chrome 159 verwendete natives WordPress-7.1.4-Markup
und die vom Skye-Bundler geschriebenen Bytes. Zwei direkt aufeinanderfolgende
klassische Skripte wurden bei derselben Ausführungsreihenfolge und denselben
Inline-Initialisierungen mit einem statt zwei externen Abrufen geladen.
Ein dazwischen registriertes `defer`-Skript behielt seinen Platz und alle drei
nativen Abrufe. Eine Datei mit eigenem `use strict` blieb separat und führte
ihren Testcode im Strict Mode aus. Die Prüfungen liefen mit synthetischen
Skripten auf Loopback. Die Abnahme eigener Pakete und Formulare erfolgt auf
der tatsächlichen Projektseite. [Skriptauslieferung](website-delivery.md#geprüfte-statische-scripts)

`tests/performance-static-delivery.php` bestand auf WordPress 6.8.12 und 7.1.4
mit PHP 8.3.37 je 267 Prüfungen. Die zusätzlichen Fälle prüfen unter anderem
unveränderte Einzelausgabe bei fremden Handles zwischen Paketmitgliedern, bei
einem neuen Dateiinhalt unter derselben Version und bei unbekannten Ausgabefiltern.

## Backend-Cascade 3.4.1 · 06.11.2026

Isolierte Basis ist der tatsächlich installierte 3.4.0-Commit `b78d1177c18042a2371611a763ffd8f14989aede`, nicht der spätere Master. Der normale Build läuft mit Node 14.21.3 und dem unveränderten Lockgraph. Nur die Ausgabe `backend.css` ändert sich; alle übrigen Manifestwerte und referenzierten Assetbytes sind gegen den belegten b78-Export unverändert.

Die nativen Brandingtests bestehen unter PHP 8.3.36 mit WordPress 7.1.4 und 6.8.12 jeweils 153 Assertions. Ein unabhängiger zweiter Lauf bestätigt beide Ergebnisse. Die Tests melden keine persistenten SQL-Schreibzugriffe oder HTTP-Aufrufe; Benutzer-Farbschemata werden nicht gespeichert.

Der begrenzte Core-CSS-Browsernachweis unter Chrome 156.0.8078.80 auf macOS umfasst zwei Paletten sowie native Basis-, Modern- und Blue-Styles: 108 Zustandsassertions auf 7.1.4 und 114 auf 6.8.12. Die vorbereiteten nativen UI-Zustände werden mit echten Maus-/Fokusaktionen geprüft. Der Zusatz auf 6.8 bestätigt, dass der Linkbutton-Fokusschatten seine ursprüngliche 2px-Geometrie behält. Der Test wartet auf echte Core-Transitions, statt sie abzuschalten. Die drei bestehenden Browser-CI-Jobs führen diesen zusätzlichen Test aus; ihre tatsächlichen Läufe sind dadurch nicht behauptet.

Dies ist kein bereits ausgerollter Kundenstand und keine Abnahme durch echte Safari-, Firefox-, Windows- oder Touch-Geräte. Eine tatsächliche authentifizierte Kundenansicht, Freigabe, Veröffentlichung und Installation werden im Kundenprojekt separat nachgewiesen. Private Protokolle und Inventare liegen im Rocketsky-Arbeitsverzeichnis unter `.runtime/skye-branding-341-20261106/`.

## Ergänzung 05.11.2026 – vorbereiteter Skye-3.3.0-Quellstand

Auf Basis von 3.2.2 (`d2685a3b7acbc65e67f5d607b23f9c41a967350a`) wurden im isolierten Branch `work/native-form-media-contracts` die generischen Formulargrenzen und die explizite responsive WebP-Vorladung ergänzt. Der ursprüngliche Quellcheckout und installierte Kunden-/Herstellerpakete bleiben unverändert. Es gab keinen Push, Kundenrollout oder automatisches Fork-Upgrade.

- [Formular-/Hookregressionen](forms-native-contracts.md): je Core 129 Controls-, 54 Critical-, 51 Empty-Style- und 46 Strategie-Assertions. Beide Core-Stände 7.1.4/6.8.12 bestehen unter lokalem PHP 8.3.26 und nativem PHP 8.3.36; keine GF-/Akismet-Website wird gebootstrapt.
- [Medien-/Preload-Regressionsmatrix](responsive-image-preloads.md): je Core 590 Assertions einschliesslich 50 neuer Preloadfälle mit tatsächlichem GD/WebP und privater SQLite-Testbibliothek. Keine MySQL-/InnoDB- oder Browserabnahme daraus ableiten.
- Privater Original-Node-14.21.3-/CentOS-7.9-Build: 26 Ausgaben und Manifest bytegleich zum lokalen Node-24.22.2-Build; [Beleg](evidence/native-build-3.3.0.json). Buildabhängigkeiten wurden aus einem nachweislich identischen privaten Lockgraph kopiert, keine Systemabhängigkeit installiert.
- Native Architektur-/Vertragsprüfung: 98 Dateien ohne Befund. Formatter-Dry-run aller sechs geänderten Implementierungs-/Regressionsdateien: keine vorgeschlagene Änderung. Der [Quellstand](evidence/source-approval-3.3.0.json) ist gehasht. Ein vollständiger 3.3-Releaseexport, dessen CI und echte Browser-/WEBFORM-/Geräteabnahmen sind damit nicht behauptet.

## Historischer Nachweis Skye 3.0.0

Dieser Nachweis führt die Prüfstände nach Version. Die ersten Abschnitte dokumentieren den Basisstand Skye 3.0.0 vom 04.11.2026 auf `refactor/skye-3`; spätere Abschnitte ergänzen die ausdrücklich genannten Änderungen. Die aktuellen Branding- und Quellenprüfungen stehen unter [Skye 3.4.0](#backend-branding-und-quellenhärtung-340). Kundenintegration und Rollout werden jeweils im Kundenprojekt nachgewiesen. Logik, Styling und reine Formatierung sind getrennt in Git nachvollziehbar; [Herkunft](backports.md), [Migration](migration-3.md) und [Freigabe](implementation-scope.md) beschreiben den Umfang.

## Lokale Umgebung

macOS 14.8.3 (23J220), Apple Silicon/arm64; PHP 8.3.36 mit GD/WebP, PDO SQLite, DOM, mbstring und Tokenizer. Der ursprüngliche Prüfstand verwendete Node 24.22.2/npm 12.2.1. Die CentOS-Anpassung baut mit dem offiziellen Node-14.21.3-Darwin-x64-Binary unter Rosetta und npm 6.14.18; die modernen Testharnesses laufen davon getrennt mit Node 24. Node wurde aus dem offiziellen Distributionsverzeichnis bezogen und gegen dessen SHA-256-Liste geprüft. Produktions-PHP verwendet keine Node-/Composer-Pakete. Die separaten Qualitätswerkzeuge sind mit Composer 2.11.1 installiert und gelockt: PHP CS Fixer 3.95.27 und PHP Parser 5.9.0.

Die nativen Core-Prüfungen verwenden unveränderte WordPress-Quellen 6.8.12 und 7.1.4. Vollständige Wegwerf-Installationen verwenden zusätzlich das unveränderte SQLite-Plugin 3.1.3 und phasenweise das originale Classic-Editor-Plugin 1.7.0. Archivherkunft, Prüfsummen, Eigentumsgrenzen und Wiederholung sind in [Testinstallation](testing-setup.md) dokumentiert. Mail und externe HTTP-Transporte sind gesperrt; die Browser greifen nur auf den Loopbackserver zu. ACF PRO, Redis und produktive Zugangsdaten sind nicht installiert.

## Ausgeführte Prüfungen

| Bereich | Tatsächlicher Lauf | Ergebnis und Aussagegrenze |
| --- | --- | --- |
| Architektur und Dokumentation | PHP-Parser über 86 eigene PHP-Dateien; sieben positive/negative Checker-Fixtures | Null Befunde; erkennt die implementierten Architektur-/Tagregeln. Begründung und historische Genauigkeit wurden zusätzlich anhand Herkunft und Git geprüft; Tags allein beweisen diese nicht. |
| Format und Syntax | PHP CS Fixer über 85 Dateien; PHP-Parser; 16 JS-Syntax-/LF- und 15 Sass/CSS-LF-Prüfungen | Null vorgeschlagene Formatänderungen. Die tatsächliche Sass-Grammatik wird durch den Produktionsbuild geprüft. Kein Umformatieren fremder oder erzeugter Dateien. |
| Komponenten und Modelle | Echter Loader und echte Templates, je 91 Aussagen mit und ohne verfügbare ACF-API | Beide isolierten Pfade grün. Core-/ACF-API-Ausgänge sind hier begrenzte Gegenstellen; echte Core-Installation wird separat geprüft. ACF-Anwesenheit wird durch begrenzte Providergegenstellen dargestellt; das ersetzt keine echte ACF-PRO-Integration. |
| Security | 41 Aussagen gegen die tatsächlichen Theme-Callbacks über die echte Core-Hookengine | Beide Core-Versionen grün; begrenzte Rechte-/Optionsgegenstellen prüfen verweigerte Saves, Classic-Switch-Suppression, Multisite-Optionsgrenzen, Favicon-Abwesenheit und gezielte Cacheinvalidierung nach nativen Optionsänderungen. Kein Penetrationstest oder vollständiger Plugin-Audit. |
| Assets und Performance | 35 Asset-, 46 Strategie-, 51 Empty-Style-, 99 Formular- und 27 Critical-/Preload-Aussagen je Core-Version | Native Register, Parser, Abhängigkeiten und Serializer; unbekannte und beschädigte Verträge behalten ihren Fallback. Gravity Forms und Members werden an ihren begrenzten API-Grenzen geprüft, nicht als installierte Vollprodukte. |
| Medien | 540 Aussagen je Core-Version gegen Produktionsklassen, tatsächlichen Komponentenloader, SQLite-Prädikate und echten GD/WebP-Encoder | Native Quellen bleiben erhalten; vollständige kleinere Alternativen, Fehler, CAS/Leases, Aufbewahrung, Cron und Wiederaufnahme geprüft. Der finale Lauf prüft auch verlorene Discovery-/Cleanup-Termine und native Cacheinvalidierung; Umfang und offene Hostingprüfung in [Medien](media.md). |
| PHP-Gesamtlauf | Alle zehn ausdrücklich klassifizierten Programme, je in frischem Prozess | Auf PHP 8.3.36 mit Core 6.8.12 und 7.1.4 jeweils ohne fehlgeschlagenen Prozess. Keine dynamischen Skipfilter. |
| Build, Watch, Browserloader und Export | Acht Node-Tests, darunter echte Kompilierung, Watch-Neuerkennung, absichtlicher Quellfehler und Wiederaufnahme, 70 Loader-Aussagen und vier Exportregressionen | Acht bestanden, null übersprungen. Letzter gültiger Build bleibt nach Fehler unverändert. Die Exportregression verwendet ein eigenes Wegwerf-Gitrepository. |
| Native Installation | Beide vollständigen WordPress-Versionen, wiederholbares Setup, Themeaktivierung ohne ACF/Redis, danach originales Classic-Editor-Plugin mit konkurrierenden Präferenzen | Native Editor-/Widgetentscheidungen, sichere Manifeste/Pfade, unveränderte Plugin-Templates und keine öffentliche Datenmigration geprüft. Je sechs zusätzliche Aussagen prüfen den tatsächlichen nativen Footer-Widgetrenderer mit aktiver/leerer Sidebar ohne gespeicherte Widgetänderung. SQLite ist kein MySQL-/MariaDB-Nachweis. |
| Direkter HTTP-Zugriff | Sechs Standalone-PHP-Prüfprogramme über einen separaten lokalen Server | Je HTTP 403; der normale Testrouter verweigert Entwicklungsdateien zusätzlich. Releaseexport entfernt Tests und Tools vollständig. |
| Abhängigkeiten | Saubere Installation aus npm-Lockfile, npm-/Composer-Audit | Je null bekannte Sicherheitsmeldungen am Prüfdatum. Zeitgebundener Nachweis, keine Zusage über künftig unbekannte Lücken. |

Der Formatter meldet beim Aufruf aus dem Theme-Root die fehlende dortige `composer.json`. Das Theme hat absichtlich keine Composer-Runtime; das Manifest liegt ausschliesslich unter `tools/coding-standards/`. Die aktivierten Regeln verändern Whitespace und Klammerstruktur, keine PHP-Sprachfeatures. Der Hinweis wird nicht als Testfehler oder als unterdrückter Fehler dargestellt.

## Tatsächliche Browserläufe

Echte Headless-Browser auf macOS, gesteuert durch die separat vorhandene Playwright-Laufzeit 1.62.1. Die Produktionsseite enthält diese Laufzeit nicht. Die normale Suite prüft zehn Routen bei 320, 390, 768 und 1440 CSS-Pixeln: Start, Seite, Unterseite, Beitrag, lange Inhalte, gespeicherte Blockinhalte, Passwortschutz, Suche mit/ohne Ergebnis und 404. Hinzu kommen native Navigation, Drawer-/Menütastatur, Fokus/Skip-Link, No-JS, Ressourcenfehler/-dubletten und verweigerte Entwicklungspfade.

| Browser | Tatsächlich geprüft | Ergebnis |
| --- | --- | --- |
| Google Chrome 155.0.8059.40 | 40 Routen-/Viewportfälle; zusätzlich Touch-Emulation 390×844 und 844×390 | 196 registrierte Prüfpunkte bestanden. Touch-Emulation ist kein iPhone-/Android-Test. |
| Playwright Firefox 153.0 | 40 Routen-/Viewportfälle, Tastatur und No-JS | 192 registrierte Prüfpunkte bestanden. Keine Firefox-Touch-Geräteabnahme. |

Die Suite prüft horizontale Menüpositionen tatsächlich über ihre Geometrie. Dadurch wurde die Bootstrap-6-Kollision zwischen nativen WordPress-`menu-item`-LI-Klassen und gleichnamigen Bootstrap-Bedienelementen sichtbar und behoben. Ein ungetrennter 240-Zeichen-Inhalt überschritt bei 320 Pixeln vorher die Inhaltsbreite; der separate Stylingfix verhindert diesen Überlauf. Screenshots der vollständigen Standardansichten, nach Tastaturbedienung und ohne JavaScript wurden lokal erzeugt und die Standardansichten visuell geprüft. Die jetzt nativ ausgegebenen Footer-Widgets waren in den tatsächlichen Browseransichten sichtbar; leere Sidebars sind zusätzlich durch die native Site-Suite geprüft.

Der zusätzliche positive Critical-Test verwendet eine ausdrücklich begrenzte synthetische Seite: kein beliebiger Bodyinhalt im ersten Viewport, Footer unterhalb davon, Systemfont. Bei 390 und 1440 Pixeln hält der Browser die vollständige CSS-Antwort bis nach `DOMContentLoaded` zurück. Chrome 155 und Firefox 153 bestanden je 37 Aussagen zu sichtbarer Geometrie/Typografie, einmaliger Übertragung, spätem Opt-out und No-JS. Die temporäre MU-Fixture wird nur in der eigenen lokalen Wegwerf-Site installiert, überschreibt nichts und wird im Abschlussblock entfernt. Der Screenshot vor CSS-Freigabe deaktiviert nur Playwrights Hilfswartezeit auf Fonts: Firefox wartet dabei auf die absichtlich gehaltene CSS-Antwort. Der Helper lässt dafür ausschliesslich den geprüften Systemfont-Vertrag ohne `@font-face`/`@import` zu und stellt die Prozesseinstellung wieder her; tatsächliche CSS-, Geometrie- und Typografieprüfungen bleiben aktiv. Dieser Test bestätigt keinen unbekannten Projekt-Viewport.

Die zusätzlich für macOS 14 erhältliche eingefrorene Playwright-WebKit-Ausgabe liess sich mit dieser Laufzeit nicht verwenden: `Page.overrideSetting` verweigerte `PushAPIEnabled` bereits vor dem ersten Seitenaufruf. Normal- und Critical-Versuch sind deshalb keine bestandenen WebKit-Läufe. Die isolierte Fixture und eigenen Prozesse wurden danach entfernt; Safari-/iOS-Abnahme bleibt offen.

## GitHub Actions im Originalrepository

Die Browserjobs auf Ubuntu 24.04 installieren ihre nativen Abhängigkeiten über den unveränderten Playwright-Installer. Der eigene Helfer `tools/testing/browser-dependencies.sh` verwendet dafür eine temporäre APT-Konfiguration mit separaten Paketlisten, offiziellen Ubuntu-HTTPS-Archiven und dem nativen Ubuntu-Archivschlüssel. `/etc/apt` und die Playwright-Dateien werden nicht verändert. Die Konfiguration wird dem bereits privilegiert gestarteten Installer ausdrücklich mitgegeben, damit sie beim Prozesswechsel erhalten bleibt. Ubuntu dokumentiert diesen [APT-Konfigurationsweg](https://ubuntu.com/pro-client/docs/en/docs/howtoguides/use_custom_apt_config/); der [Playwright-Installer 1.64.1](https://github.com/microsoft/playwright/blob/v1.64.1/packages/playwright-core/src/server/registry/dependencies.ts) führt weiterhin die eigentliche Paketauswahl und Installation aus.

Anlass ist der [WebKit-Abbruch für `58ffa98`](https://github.com/rktsky/wptheme.skye/actions/runs/42110271594): Der voreingestellte Azure-Ubuntumirror lieferte Pakete so langsam, dass das Joblimit vor dem ersten Browsertest erreicht wurde. Dieser Lauf ist kein bestandener WebKit-Nachweis. Alle vier PHP-/Core-Jobs desselben Quellstands bestanden jeweils die 193 nativen Wächteraussagen. Der separate Browserdownload und die vollständigen Browserprüfungen bleiben Pflicht; weder ihr Umfang noch das Joblimit werden reduziert. Der tatsächliche neue Hosted-Lauf wird separat bewertet.

Der [GitHub-Lauf für `4201040`](https://github.com/rktsky/wptheme.skye/actions/runs/41817410124) auf `refactor/skye-3` bestand am 04.11.2026 **alle neun Jobs**. Er prüft den Node-14-Build und zusätzlich das originale CentOS-7.9-Userland auf Ubuntu 24.04. Der frühere [Acht-Job-Lauf für `df7fb75`](https://github.com/rktsky/wptheme.skye/actions/runs/41790028997) verwendete noch Node 24 als Compiler; der aktuelle Lauf ersetzt diesen Buildnachweis.

| Job | Tatsächlicher erfolgreicher Umfang |
| --- | --- |
| Build und Release | Node 14.21.3/npm 6.14.18, strikte gelockte Installation/Audit, Syntax, Produktionsbuild und sauberer Releaseexport; separater Node-24.22.2-Testprozess mit Node-14-Compiler für Build-/Watch-/Fehler-/Exportregressionen sowie alle 70 Loader-Aussagen |
| CentOS 7 / Node 14 | Originales CentOS 7.9 mit glibc 2.17, offizielle Node-14-Linux-Binaries, frische npm-6-Installation und alle sieben Build-/Watch-Prüfgruppen einschliesslich Wiederaufnahme und SIGTERM |
| PHP 8.3 / WordPress 6.8.12 | Vollständige zehn Standalone-Prozesse, darunter 540 Medienaussagen, sowie native Footer-/Siteprüfung vor und nach Original-Classic-Editor-Aktivierung |
| PHP 8.4 / WordPress 6.8.12 | Derselbe vollständige Prüfumfang auf der unterstützten neueren PHP-Laufzeit |
| PHP 8.3 / WordPress 7.1.4 | Derselbe vollständige Prüfumfang mit aktuellem Core |
| PHP 8.5 / WordPress 7.1.4 | Derselbe vollständige Prüfumfang mit aktuellem PHP und Core |
| Chromium | 40 Routen-/Viewportfälle sowie 37 Critical-Prüfpunkte, inklusive No-JS und spätem Opt-out |
| Firefox | Derselbe vollständige Seiten- und Critical-Umfang |
| WebKit | Derselbe vollständige Seiten- und Critical-Umfang; die Linux-Engine ist kein nativer Safari-/iOS-Nachweis |

Die Browser verwenden die separate Playwright-Laufzeit 1.64.1. Die genaue Engineversion steht im jeweiligen hochgeladenen `result.json`; im WebKit-Diagnoselauf wurde Version 27.2 tatsächlich gemeldet. Genaue PHP-Patchstände und Runnerdetails bleiben im jeweiligen Jobprotokoll nachvollziehbar. Die eng angegebenen PHP-/Browserartefakte schliessen ihre versteckten Testpfade ausdrücklich ein; keine vollständige `.git`-Struktur, Sitekonfiguration oder Datenbank wird hochgeladen.

Die vorangehenden [ersten](https://github.com/rktsky/wptheme.skye/actions/runs/41786012128), [zweiten](https://github.com/rktsky/wptheme.skye/actions/runs/41786557501), [dritten](https://github.com/rktsky/wptheme.skye/actions/runs/41787577241) und [vierten](https://github.com/rktsky/wptheme.skye/actions/runs/41788876131) Fehlerläufe bleiben einsehbar. Folgende tatsächlichen Probleme wurden korrigiert:

- Eigene wirkungslose `imagedestroy()`-Aufrufe entfernt; der SQLite-Testadapter verwendet ab PHP 8.4 `Pdo\Sqlite::createFunction()`. Die ältere native API bleibt gezielt auf der Mindestlaufzeit PHP 8.3.
- Die Matrix besteht aus vier vollständig ausgeführten unterstützten Paaren. WordPress 6.8 unterstützt PHP 8.5 laut [offizieller Core-Matrix](https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/) nicht; diese Kombination wird nicht durch Originalpatches oder Warnunterdrückung scheinbar grün gemacht.
- Die PNG-Testauswertung liest echte RGBA-Werte unabhängig von Palette oder Truecolor. Der alte Bitshift konnte einen gültigen Paletteindex mit Transparenz verwechseln. 15 zusätzliche echte Save-/Reload-Aussagen prüfen transparente, halbtransparente und opake Pixel beider Modelle; die native Resize-Transparenzgrenze bleibt erhalten.
- Der WebKit-Lauf belegte einen vor Netzwerkfreigabe abgebrochenen Preload und genau eine vollständig erfolgreiche CSS-Antwort. Die Prüfung zählt jetzt genau einen abgeschlossenen HTTP-200-Transfer, erlaubt weitere Versuche ausschliesslich bei nachgewiesenem Abbruch vor Freigabe ohne Antwortstatus und verlangt vollständige Beobachtung aller Versuche. Zusätzlich wird das tatsächlich zugeordnete, geladene Stylesheet mit nichtleerem CSSOM geprüft. Echte doppelte Übertragungen, fehlende Antworten und unerwartete Fehler schlagen weiterhin fehl.
- Begrenzte native GitHub-Fehlerannotationen enthalten die tatsächliche PHP-/Browserdiagnose. Vollständige Joblogs, Artefakte und fehlschlagende Exitcodes bleiben erhalten; dies ermöglicht die Diagnose auch bei zusätzlich geschütztem Logdownload.

Diese CI-Korrekturen betreffen Prüfwerkzeuge, Versionsdeklaration und Nachweise; der Theme-Produktionscode wurde dafür nicht geändert. Es wurden keine Tests übersprungen, Fehler unterdrückt oder WordPress-/Drittanbieter-Originaldateien gepatcht. Quellen: [GitHub Workflow Commands](https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-commands#setting-an-error-message), [PHP 8.5 Deprecations](https://www.php.net/manual/en/migration85.deprecated.php).

## Direkter Build auf CentOS 7

Build und Watch verwenden jetzt den Portalstand Node 14.21.3/npm 6.14.18 mit Lockfile v1 und strikter Engineprüfung. Der lokale Build erzeugt 24 Assets mit fünf Original-Lizenzen. Beide Paketaudits (npm 6 sowie ein aktuelles separates npm) melden am 04.11.2026 null bekannte Advisories; der Lockfile-Hash bleibt dabei unverändert. Die native Lightning-CSS-Bibliothek wird erst für einen tatsächlichen Build geladen, sodass reine Manifestprüfungen keine fremde Prozessorarchitektur laden müssen.

Die drei Build-/Watch-Tests und vier Release-Testgruppen bestehen mit Compiler `v14.21.3` und Harness `v24.22.2`; der Release-Metadatensatz nennt die tatsächliche Compilerlaufzeit. Alle bisherigen Fehlerfälle bleiben aktiv. Die vollständige CSS-Layerreihenfolge bleibt nach der Optimierung in Full-, Mobile- und Critical-CSS gleich: `colors, config, root, reboot, layout, content, forms, components, custom, helpers, utilities`. Der Critical-Auszug liegt weiter unter seinem 96-KiB-Budget. Der direkte Node-14-Loaderlauf besteht alle 70 Assertions.

Der lokale CentOS-Lauf für `4201040` bestand am 04.11.2026 alle sieben Prüfgruppen: originales CentOS 7.9 mit glibc 2.17 und Node 14.21.3/npm 6.14.18; frische strikte Installation der 77 Pakete; normaler `npm run build`; fehlgeschlagener CLI-Build mit unveränderter letzter Ausgabe und erfolgreicher Wiederaufnahme; Fehler und Wiederaufnahme im laufenden Watch; neue PHP-Quellen und verschachtelte Assetdateien; SIGTERM während eines Builds mit sauberem Abschluss. Die Originaldateien von glibc, libstdc++ und Loader hatten vor und nach dem Lauf dieselben SHA-256-Digests. Das erste Teilprotokoll bleibt als fehlgeschlagen erhalten: Eine globale npm-Einstellung hatte auch den expliziten Build übersprungen. Die Korrektur begrenzt `--ignore-scripts` auf die Installation.

Der Lauf verwendete das digestgebundene CentOS-Image unter amd64-Emulation in einer lokalen ARM64-Linux-VM mit geteiltem Kernel `6.8.0-117-generic`. Die Quellen und das offizielle Node-Archiv wurden über eigene temporäre Docker-Volumes schreibgeschützt eingebunden; Systembibliotheken und VM-Konfiguration blieben unverändert. Beide eigenen Container und alle vier Volumes wurden entfernt. Die Ergebnisdateien liegen unter `.git/runtime/centos7-copy-proof-6f27c048284b4a12/`.

Der zusätzliche CentOS-Job im [GitHub-Lauf für `4201040`](https://github.com/rktsky/wptheme.skye/actions/runs/41817410124) bestand denselben vollständigen Build-/Watch-Umfang. Er verwendet dasselbe Originalimage und dasselbe offizielle Node-Archiv mit schreibgeschützten Host-Bind-Mounts auf dem Ubuntu-Runner. Der vorherige [Lauf für `06558ce`](https://github.com/rktsky/wptheme.skye/actions/runs/41816784219) dokumentiert den behobenen npm-Einstellungsfehler. Beide erfolgreichen Containerprüfungen teilen den jeweiligen Hostkernel und ersetzen keinen Test auf einem CentOS-7-Server mit Kernel 3.10.

| Originaldatei | Geprüfte Voraussetzung |
| --- | --- |
| Node 14.21.3 Linux x64 | Archiv-SHA-256 `05c08a107c50572ab39ce9e8663a2a2d696b5d262d5bd6f98d84b997ce932d9a`; tatsächliches ELF benötigt höchstens GLIBC 2.17, GLIBCXX 3.4.18 und CXXABI 1.3.5 |
| Lightning CSS 1.31.1 Linux x64 GNU | npm-Integrität geprüft; Binary-SHA-256 `751bc92429f1f1c70e330c01dcdc274d478def6f9a93ae0b14a98b6919f171a4`; höchstens GLIBC 2.14, keine libstdc++-Symbole |

Die tatsächlichen Node-14-Compilerprozesse und ihre Version werden von den modernen Build-/Release-Testharnesses getrennt ausgewiesen. Ein erfolgreicher Node-24-Testprozess allein gilt nicht als Node-14- oder CentOS-Nachweis. Ein Test auf einem realen CentOS-7-Host mit dessen Kernel bleibt vom Containerlauf zu unterscheiden.

## Reproduzieren und Protokolle

Voraussetzungen und Installation der Prüflaufzeiten sind oben und in [Testinstallation](testing-setup.md) beschrieben. Nach dem gelockten Installieren der Qualitätswerkzeuge und Buildabhängigkeiten:

```sh
composer install --working-dir=tools/coding-standards --no-interaction --prefer-dist --no-scripts
composer audit --working-dir=tools/coding-standards --no-interaction
npm ci --ignore-scripts
npm audit --audit-level=moderate
npm run lint:js
npm run lint:style
php tools/coding-standards/check.php
php tools/coding-standards/vendor/bin/php-cs-fixer fix --dry-run --diff --config=.php-cs-fixer.dist.php
npm run build
SKYE_BUILD_NODE=/absoluter/pfad/node14 /absoluter/pfad/node24 --test tests/build.test.mjs tests/critical-loader.test.cjs tests/mobile-navigation.test.cjs tests/release.test.mjs
SKYE_WORDPRESS_CORE=/absoluter/pfad/wordpress SKYE_SITE_ROOT=/absoluter/pfad/.git/runtime/site/wordpress php tools/testing/run.php
```

Die zweite Core-Version braucht einen eigenen expliziten Gesamtlauf. Die vollständig gestartete native Site zusätzlich mit `SKYE_SITE_ROOT=/absoluter/pfad/site/wordpress php tests/core-sidebar-native.php` sowie `tests/site-verify.php` vor und nach `--activate-classic-plugin` prüfen. Nach Start ihres lokalen Servers:

```sh
SKYE_TEST_ORIGIN=http://127.0.0.1:8973 SKYE_BROWSER=chromium /absoluter/pfad/node24 tests/browser.cjs
SKYE_TEST_ORIGIN=http://127.0.0.1:8973 SKYE_BROWSER=chromium /absoluter/pfad/node24 tests/browser-critical.cjs
```

`SKYE_PLAYWRIGHT_MODULE` benennt die separate Playwright-Installation, `SKYE_BROWSER_EXECUTABLE` bei Bedarf die tatsächlich geprüfte Browserdatei. Firefox/WebKit werden ausdrücklich über `SKYE_BROWSER` gewählt. Keine parallelen Critical-Läufe in derselben Site: Die MU-Fixture wird exklusiv angelegt. Fehlende Voraussetzungen ergeben einen Fehler, keinen stillen Skip.

Nicht eingecheckte lokale Rohprotokolle und Fixture-Daten liegen unter `.git/runtime/`: `php-tests/<lauf>/`, `browser-<engine>/result.json` samt Screenshots, `browser-critical-<engine>/result.json` und Setup-/Auditprotokolle. Sie enthalten lokale Installationspfade und gehören nicht ins öffentliche Theme. Die JSON-Ergebnisse nennen die tatsächlich verwendete Core-/PHP-/Browserversion; die Assertionzahl ist keine Prozentangabe zur Codeabdeckung. Der [Releaseexport](release.md) erfasst den sauberen Commit, Inventar und Nutzdatei-Digests in `release.json`; ein Export ist keine bereits erfolgte Veröffentlichung.

### Chrome-Verlaufscache prüfen

Playwright 1.64.1 startet Chromium standardmässig mit
`--disable-back-forward-cache`. Verwende für den Zusatzlauf Google Chrome
mit aktivem Verlaufscache. Falls Playwright Chrome startet, nimm das
Deaktivierungsargument für diesen Lauf mit
`ignoreDefaultArgs: ['--disable-back-forward-cache']` aus dem Startprofil.
[Chromium-Startargumente in Playwright 1.64.1](https://github.com/microsoft/playwright/blob/v1.64.1/packages/playwright-core/src/server/chromium/chromiumSwitches.ts#L496).

Erfasse `pageshow` und `load` in beiden Dokumenten ab ihrem ersten Aufruf.
Navigiere im selben Tab zu einer weiteren Seite und kehre mit
`history.back()` und `history.forward()` in beide Dokumente zurück. Prüfe
jeweils `pageshow.persisted === true` und die wieder sichtbaren
Bedienelemente. Bei einer Wiederherstellung feuert `load` kein zweites Mal.
Eine Traversierung mit `persisted === false` zählt als neuer Seitenaufruf.
[Verlaufscache und Seitenereignisse](https://web.dev/articles/bfcache).

## Backend-Branding und Quellenhärtung 3.4.0

Der veröffentlichte Lauf [`42063507261`](https://github.com/rktsky/wptheme.skye/actions/runs/42063507261) für Sourcecommit `ee0d9310a06a6fea2d15894b0f3ea25544a10be1` hat alle neun Jobs erfolgreich abgeschlossen: Asset-/Releaseexport, direktes Node-14-Build/Watch im CentOS-7-Userland, vier unterstützte PHP-/WordPress-Paare sowie Chromium, Firefox und WebKit. Das ist ein tatsächlicher Hosted-Lauf; die folgenden lokalen Nachweise haben ihren eigenen Umfang.

Lokaler Nachweis vom 05.11.2026 auf macOS/arm64 mit PHP 8.3.36. Beide unveränderten WordPress-Versionen 6.8.12 und 7.1.4 führen jeweils alle 17 ausdrücklich klassifizierten PHP-Programme erfolgreich aus. Darin enthalten: je 125 Branding-, 58 Bildkandidaten- und 246 Static-Delivery-Aussagen. Die Branding-Suite umfasst den HTML-Ausgabekontext des nativen Login-Headertexts einschliesslich Site-Namen mit Sonderzeichen. Die neuen Branding- und Bildkandidatenpfade verursachen in diesen Tests keine persistenten SQL-Schreibzugriffe oder HTTP-Aufrufe.

Die Pfadregressionen tauschen Zwischenverzeichnisse und Root-Generationen in einem separaten Prozess aus, während der lesende Prozess einen warmen PHP-Pfadcache hat. Der SourceReader sowie die Branding-Styles lehnen fremde Ziele ab. Zulässige Root-Symlinks und indirekte relative Verknüpfungen bleiben verfügbar; Schleifen, Pfadbudgets, atomare Dateiwechsel, Löschung/Wiederanlage und Speichergrenzen sind abgedeckt.

Node 14.21.3 kompiliert 27 aktuelle Assets. Die acht Build-/Watch-/Release-Testgruppen laufen mit getrenntem Node-24.22.2-Harness und tatsächlichem Node-14-Compiler. Dreizehn gezielte Parsergegenproben prüfen unter Node 14 auch Layerpriorität, alternative Rootselektoren, Kommentare an Eigenschaftsgrenzen und mehrdeutige Farbdefinitionen. Mehrdeutige Fälle brechen ab; sie erzeugen keine geratenen Markenfarben.

Eine private CSS-Renderfixture verwendet die unveränderten tatsächlichen Core-Styles beider Versionen und die gebauten Skye-Skins: 16 Ansichten mit Standard-, Korall-, Weiss- und Gelbpalette, darunter dunkle Websitehintergründe. Chrome 156.0.8078.80 mit Playwright 1.62.1 besteht 296 Renderaussagen und 64 ergänzende Rand-/Schattenprüfungen. Sichtbare Radio-/Checkboxmarkierungen, weisse Formularflächen, Fokus, Links, Buttons und unveränderte native deaktivierte Farben sind geprüft. Der kleinste geprüfte Kontrollrand-/Schattenkontrast liegt bei 4,52:1. Vier Weiss-/Korallansichten wurden zusätzlich visuell gelesen.

Die Renderfixture ist eine gezielte Prüfung synthetischer nativer Controls, kein Nachweis aller echten Dashboardseiten oder physischer Geräte. Kundenansichten, Formularflüsse und die tatsächlichen Foundation-Übernahmen werden in Rocketsky und Francesca Schori separat gegen ihre jeweiligen Ausgangsstände geprüft. Es wird keine neue öffentliche Geschwindigkeitsmessung behauptet. Die Architekturprüfung erfasst 105 eigene PHP-Dateien ohne Befund; der Formatter meldet keine vorgeschlagenen Änderungen.

## Separater MU-Updatewächter 1.0.0

Die [native Updatewächter-Suite](../tools/update-guard/README.md) ist ein eigener vollständiger Site-Einstieg unter `tools/update-guard/tests/native.php`. Sie gehört nicht zu den Standalone-Prozessen unter `tests/`. Der Workflow führt sie in den vier vorhandenen PHP-/Core-Paaren nach dem Fixture-Setup aus; `SKYE_SITE_ROOT` und das bestehende Profilsetup bleiben unverändert. Der getrennte offizielle WP-CLI-PHAR `2.12.0` wird vor Ausführung gegen seinen festen SHA-256-Digest geprüft. Es gibt keinen optionalen Skip und keinen zusätzlichen Job.

Der lokale Fachnachweis für 1.0.0 umfasst je 158 Aussagen auf den unveränderten Coreversionen 6.8.12 und 7.1.4 unter PHP 8.3.36. Zusätzlich wurde der tatsächliche neue Workflow-Schritt lokal gegen die eigene 6.8.12-Site ausgeführt: 158 Aussagen bestanden. Ein kontrollierter Fehler des Aufrufharnesses ohne Änderung einer Quelldatei bewahrte Exitstatus 7, vollständige Diagnose und korrekt escaped GitHub-Fehlerannotation. actionlint 1.7.12 prüft den Workflow ohne Befund. Der Ausgangsstand wurde über [PR27](https://github.com/rktsky/wptheme.skye/pull/27) nach zwei erfolgreichen Neun-Job-Läufen in `75a31c6` integriert.

Der Pointfix 1.0.1 ergänzt einen real bestätigten Zweiprozessfall: Ein anderer WordPress-Prozess ändert die aktiven Themeoptionen, während der Updater noch alte autoloaded Werte hält. Die Prüfung liest zusätzlich ausschliesslich `template` und `stylesheet` frisch über einen vorbereiteten Read-only-SELECT. Je 193 Aussagen bestehen lokal unter PHP 8.3.36 mit beiden unveränderten Coreversionen. Die neuen Fälle belegen Ablehnung vor dem Update und bei einem Wechsel nach ZIP-Freigabe nochmals vor Core-Priorität 10, identische Originaldateien/Aktivlisten und unveränderte alte Parent-Cachewerte ohne Flush. Alle 158 Bestandsfälle bleiben enthalten. Commit `75a31c6` bleibt als unveränderter Ausgangsstand erhalten; dessen grüne Läufe belegen diesen neuen Cachefall nicht. Die bestehende CI-Verkabelung führt die ergänzte Suite weiterhin in allen vier deklarierten PHP-/Core-Paaren aus; zusätzliche Frontendqueries, Profilformatänderungen oder Stageeingriffe gehören nicht zum Fix. Die [Hosted-Nachweise für `e800981`](evidence/ci-update-guard-1.0.1.json) belegen zwei vollständig erfolgreiche Neun-Job-Läufe einschliesslich WebKit und je 193 native Wächteraussagen in allen vier PHP-/Core-Paaren. Sie ersetzen keine Kunden- oder Stageabnahme.

## Offene Abnahmegrenzen

- Der oben verlinkte grüne Hosted-Lauf belegt ausschliesslich seine deklarierten PHP-/WordPress-Paare und Linux-Engines. Andere Kombinationen werden nicht als ausgeführt ausgegeben.
- Native Safari-Versionen auf macOS/iPhone/iPad, Edge auf Windows und Chrome auf physischen Android-Geräten stehen aus; ebenso vollständige Notebook-/Tablet-/Touch-, Zoom- und virtuelle-Tastatur-Abnahme. Playwright-WebKit ersetzt keinen dieser Nachweise.
- MySQL-/InnoDB-Mehrprozessbetrieb, reales Hosting-Cron, Imagick, externer Redis-Provider und aktive ACF-PRO-/Gravity-Forms-/Members-Produkte müssen bei der jeweiligen Projektintegration geprüft werden. Die native SQLite-Site belegt keine produktive Serverkonfiguration.
- Keine generischen Lighthouse-Scores oder prozentualen Ladezeiten werden behauptet. Rohgrössen stehen in [Performance](performance.md); Medienfixturewerte in [Medien](media.md). Eine unbekannte Route erhält ohne vollständigen geprüften Critical-Vertrag den nativen Fallback.

Diese Grenzen werden nicht durch erfolgreich konfigurierte Workflows, schmale Desktopansichten oder frühere Volksgarage-Messungen ersetzt. Es wurden keine produktiven Inhalte, Kundendateien, Mails, Zahlungen oder externen Fachaktionen verändert.

## Erweiterung 3.2: native Navigation

Die neue [Mobile-Navigation](mobile-navigation.md) ergänzt den expliziten PHP-Lauf
um `mobile-navigation-native.php`. Dieser benötigt zusätzlich die vollständig
installierte eigene `SKYE_SITE_ROOT`-Fixture derselben zu prüfenden Core-Version.
Am 04.11.2026 bestanden lokal 53 Assertions mit dem tatsächlichen WordPress-7.1.4-
Menuwalker und nativen Asset-/Filterregistrierungen sowie alle 13 PHP-Prozesse.
Der Produktionscompiler war Node 14.21.3, der getrennte Testharness Node 24.22.1;
12 Node-Harnessfälle einschliesslich Build-/Watch-/Releasegrenzen und vier
Controller-VM-Szenarien bestanden. Die Controller-Fixture bildet keinen Browser
nach und ersetzt keine tatsächliche Modalschnittstellenprüfung.

Die vorhandenen drei CI-Browserengines prüfen jetzt den nativen Modalzustand,
Tab-/Shift-Tab-/Escape-Fokus, Fragmentnavigation, identischen Markenknoten,
Breakpointbereinigung, global eindeutige IDs, Desktop-/Mobile-No-JavaScript,
Scriptfehler und reduzierte Bewegung. Die neue Hosted-Ausführung wird erst nach
dem Featurepush bewertet. Die früheren verlinkten grünen Läufe belegen diese
3.2-Erweiterung noch nicht. Im Subagent war kein CUA-Browser verfügbar; eine lokale
visuelle Browserabnahme wird für diesen Stand nicht behauptet.
