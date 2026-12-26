# Native Website-Auslieferung ab Skye 3.1

Die neuen Funktionen sind additiv. Ohne Projektfilter bleiben Script- und
Stylesheet-Registrierungen vollständig nativ. CDN-Auslieferung ist standardmässig
ausgeschaltet. Es gibt keinen HTML-Output-Buffer, keine HTML-Ersetzung, keinen
Minifier und keine Änderung an Core-, Plugin- oder Quell-Assets.

## Geprüfte statische Scripts

`skye_static_script_bundle` erhält zunächst `false`. Ein Projekt kann einen
bewusst geprüften, geschlossenen klassischen Scriptgraphen beschreiben:

```php
array(
	'native_deferred_initialization' => true,
	'carrier' => 'last-original-handle',
	'sources' => array(
		'first-original-handle' => array(
			'url' => $canonical_url,
			'version' => $exact_registered_version,
			'dependencies' => $exact_registered_dependencies,
			'sha256' => $reviewed_source_sha256,
		),
		// Weitere geprüfte Quellen, einschliesslich des letzten Originalhandles.
	),
);
```

Prüfe für jede klassische Scriptdatei die registrierte URL, Version und
Abhängigkeiten zusammen mit dem SHA-256-Wert der geprüften Dateibytes. Trage
die Prüfsumme fest im Plan ein. Berechne sie beim Seitenaufruf nicht aus der
gerade installierten Datei. Geänderte Dateien brauchen eine erneute Prüfung,
auch wenn die registrierte Version gleich geblieben ist.

Das Projekt prüft, ob die Dateien ihre Einzel-Tags, separate Gültigkeitsbereiche,
`document.currentScript` oder relativ zum Script geladene Chunks und Ressourcen
benötigen. Prüfe auch, wann vorhandene Inline-Verbraucher starten. Der
[Browserlauf](performance.md#lokale-skripte-bündeln) vergleicht Bündel und
Einzeldateien mit der tatsächlichen Initialisierung.

Die Quellen müssen in der aufgelösten Footer-Warteschlange in der Reihenfolge
des Plans direkt aufeinanderfolgen. Auch quelllose Handles unterbrechen die
Gruppe. Jeder Handle braucht die aufgelöste Footer-Gruppe und `defer`. Frühere
Quellhandles werden native Aliase. Der letzte Handle erhält die Hashdatei und
behält seine `defer`-Absicht. Core bestimmt die ausgegebene Strategie. Inline-
`before` und lokalisierte Daten bleiben separat an ihren nativen Handles. Die
Hashdatei enthält ausschliesslich unveränderte Quellbytes mit Trennzeichen.

Bei einer Gruppengrenze, externen abhängigen Handles, Inline-`after`, einer
führenden Scriptdirektive oder fremden Script-Ausgabefiltern bleibt die native
Einzelausgabe aktiv. Dasselbe gilt für abweichende URLs, Versionen,
Abhängigkeiten oder Dateibytes, ältere Pläne ohne Prüfsumme und fehlende
Dateien oder Cacheablage. Qualifiziert sind gewöhnliche anonyme GET-Aufrufe
öffentlicher Seiten. Die native Auslieferung bleibt insbesondere in Admin,
AJAX, REST, Vorschauen, Feeds und geschützten Ansichten aktiv.

## Vollständige Stylesheets einbetten

`skye_inline_stylesheets` erhält ein leeres Array. Das optionale Ergebnis ist
nach nativen Handles indiziert; jeder Wert enthält dieselben Felder `url`,
`version` und `dependencies`. Das komplette bekannte Stylesheet erscheint an
seiner bisherigen nativen Cascade-Position mit unveränderter Media-Bedingung.
Core druckt vorhandene eigene Inline-Regeln weiterhin separat dahinter.

Es findet weder eine Auswahl von Selektoren noch eine Critical-CSS-Schätzung
statt. Gewöhnliche `url()`-Werte werden gegen die kanonische Quelldatei
aufgelöst; Daten- und Fragment-URLs bleiben erhalten. `image-set()` und
`-webkit-image-set()` unterstützen bis zu 16 explizite `url()`-Kandidaten mit
positiver Dichte in `x`, `dppx`, `dpi` oder `dpcm`; Reihenfolge und Dichtetokens
bleiben unverändert. Bare Strings, `type()`, verschachtelte Bilder und Kommentare
innerhalb dieser Listen behalten den vollständigen nativen Link. Imports,
escaped Funktionen oder URLs, `image()`, fehlerhafte Kommentare/Strings und
HTML-Schliesstokens sind nicht unterstützt und behalten den ursprünglichen
Link. Fremde Linkattribute, SRI, alternative/bedingte/RTL-Varianten und bereits
veränderte native Tags behalten ebenfalls den Link. Die vorhandene
CriticalStyles-Auslieferung hat Vorrang. Ein bereits erzeugter Preload mit
seinem `noscript`-Link bleibt unverändert.

Ein [`style_loader_src`-Filter](https://developer.wordpress.org/reference/hooks/style_loader_src/)
kann bereits die fertige URL austauschen. WordPress übergibt den neuen
Wert anschliessend sowohl im Link als auch im Argument `$href`. Skye
vergleicht das Ziel deshalb beim Einbetten mit dem Plan und beim Vorladen
mit der registrierten Quelle. Die konfigurierte CDN-Adresse darf auf
dieselbe Datei verweisen. Die [Stylesheet-Version](https://developer.wordpress.org/reference/functions/wp_register_style/)
darf ausdrücklich gesetzt sein, von WordPress stammen oder bei `null`
entfallen. Bei einem anderen Ziel, abweichender Version oder zusätzlichen
URL-Parametern bleibt der Link erhalten.

Beide Wege prüfen ausserdem den Link nach den früheren
[`style_loader_tag`-Filtern](https://developer.wordpress.org/reference/hooks/style_loader_tag/).
Ein Filter kann beispielsweise `media="print"` in `media="screen"` ändern.
WordPress übergibt den nächsten Filtern weiterhin den ursprünglichen
Medienwert. Skye belässt den geänderten Link an seiner Stelle. Das gilt
auch bei fehlender Medienbedingung, abweichender ID, URL oder anderem
Dateityp sowie bei zusätzlichem Markup. Vergleiche bei der
[CSS-Abnahme](performance.md#css-beim-ersten-und-erneuten-aufruf) den
tatsächlich ausgegebenen Link und die wirksamen Regeln im Browser.

Die Quellen werden ausschliesslich über native lokale Theme-, Plugin-, Includes-
und Content-Wurzeln aufgelöst. Es gibt keinen externen Download. Einzelquellen
sind auf 1 MiB begrenzt, vollständiges CSS auf 512 KiB, JS-Bundles auf 2 MiB.
Unbekannte Symlink-Ausbrüche und Traversalpfade werden abgelehnt; explizite native
Child-/Plugin-Wurzeln dürfen selbst Symlinks sein.

## Cache und Betrieb

Eigene Ableitungen liegen unter dem nativen Upload-Verzeichnis in
`skye-static-assets/`. Sie bestehen nur aus öffentlich ausgelieferten statischen
Bytes und nicht geheimen JSON-Hashmanifesten. Quelldateien werden nie verändert.
Dateien werden über atomare temporäre Dateien veröffentlicht, bei Treffer vor
Verwendung gegen ihren Hash geprüft und bei Beschädigung nur im eigenen Cache
neu aufgebaut. Der CSS-Eingangsschlüssel bindet Quellhash, kanonische Basis und
CDN-Konfiguration; nachfolgende Besucher benötigen keinen erneuten CSS-Parse.

Alte Hashdateien werden nicht automatisch gelöscht, weil normale Seiten- und
Browsercaches noch darauf zeigen können. Eine betriebliche Bereinigung darf
nur diesen eigenen Ordner und erst nach Ablauf sämtlicher referenzierender
Caches betreffen. Ein nicht beschreibbarer Cache ergibt native Auslieferung,
keine kaputte Quellreferenz. Statische Hashdateien eignen sich für lange
Browser-/CDN-Aufbewahrung; Serverheader bleiben Hostingkonfiguration.

## Font-Hints

`skye_font_preload_position` erhält ausserhalb des bisherigen geprüften
Critical-CSS-Pfads `head`. Ein Projekt kann explizit `body` wählen, etwa bei
geprüftem vollständig eingebettetem CSS. Die bestehende Implementierung bewegt
nur exakt identische eigene Build-Fonthints und erhält Datei, Typ und CORS.
Eine zusätzliche fremde Eigenschaft oder Same-URL-Kollision behält den
ursprünglichen Head-Hint. Speicherung und Ausgabe sind an die exakte native
Style-Registrierung gebunden; Ausgabe erfolgt einmal über `wp_body_open` und
die vorhandene Font-Komponente. Das Projekt muss diesen nativen Hook aufrufen.

Eine `@font-face`-Regel erzeugt keinen automatischen Preload. Prüfe bei
lokalen Teilmengen die [Zeichenabdeckung](performance.md#zeichenabdeckung-lokaler-schriften)
und die tatsächlichen Abrufe mit den geplanten Ladehinweisen.

## CDN standardmässig konfigurierbar

Unter **Design → Skye Auslieferung** verwaltet ein Administrator die native
Option `skye_delivery`: `cdn_enabled`, `cdn_url` und eine begrenzte Liste von
`prefixes`. Core Settings API übernimmt Nonce, Berechtigungen und Speicherung;
die Option ist nicht über REST veröffentlicht. Alternativ erhält
`skye_cdn_configuration` die gelesene Konfiguration. Auch Filterwerte durchlaufen
die gleiche Validierung.

HTTPS, ein gültiger öffentlicher Host und explizit erlaubte native statische
Pfade sind erforderlich. Die Voreinstellung erlaubt native Theme-/Plugin-/
Upload-Pfade und Includes-JS/CSS. Pfade können eingeschränkt werden. Zugangsdaten,
Queries/Fragmente in der Basis, private IP-Adressen, ausführbare Dateien,
Traversal und andere Pfade sind nicht zugelassen. Die Einrichtung lädt oder
kontaktiert das CDN nicht. Betrieb, TLS, passende MIME-Typen und Font-CORS müssen
vor Aktivierung bereitstehen.

Nur gleichursprüngliche öffentliche statische URLs werden über native
Script-/Style-, Attachment-, Bildgrössen-, Srcset- und Preload-Filter gemappt.
Build-Assets, Fonts und eigene Bundle-URLs nutzen dieselbe Abbildung. Ein
gewöhnlicher `ver`-Query bleibt erhalten; signierte, Nonce- oder andere unbekannte
Queries bleiben am Ursprung. Admin, angemeldete Besucher, Form-POSTs,
Formaktionen, öffentliche Seiten-URLs, Content, GUIDs und serverseitige
HTTP-Aufrufe werden nicht verändert. Keine globale HTML-Ersetzung läuft.
`skye_canonical_asset_url` reversiert nur die genau konfigurierte eigene
Abbildung für die lokale statische Dateiauflösung.

## Website und Sprache im selben Request wechseln

Mehrere Websites können sich dieselben Dateien teilen. Skye liest das Manifest
pro Verzeichnis einmal und übernimmt bei jedem Aufruf die aktuelle
[Theme-URL](https://developer.wordpress.org/reference/functions/get_template_directory_uri/)
oder die [URL des Kindthemes](https://developer.wordpress.org/reference/functions/get_stylesheet_directory_uri/).
Die erlaubten CDN-Pfade richten sich nach dem aktuellen
[Upload-Verzeichnis](https://developer.wordpress.org/reference/functions/wp_upload_dir/).
Beim Wechsel der [Website](https://developer.wordpress.org/reference/functions/get_current_blog_id/)
oder der [Sprache](https://developer.wordpress.org/reference/functions/get_locale/)
ermittelt Skye die Pfade neu. WebP-Quellen und fehlende Varianten werden je
Website, Sprache, Anhang und Bildgrösse nur im laufenden Request gespeichert.

Prüfe bei einer Übernahme auch den Rückweg nach
[`switch_to_blog()`](https://developer.wordpress.org/reference/functions/switch_to_blog/)
mit [`restore_current_blog()`](https://developer.wordpress.org/reference/functions/restore_current_blog/).
Verwende auf beiden Websites dieselbe Anhang-ID. Vergleiche Bild und Preload,
auch wenn der Anhang auf der zweiten Website fehlt. Bei eigenen Sprachfiltern
mit unverändertem WordPress-Locale muss das Projekt die Zuordnung separat prüfen.

## Neue gebündelte Themes bei Core-Updates verhindern

Vor dem Laden von WordPress gehört folgende native Setupkonstante in
`wp-config.php`:

```php
define( 'CORE_UPGRADE_SKIP_NEW_BUNDLED', true );
```

Der Name hat **kein `WP_`-Präfix**. Core prüft diese Konstante sowohl bei der
Paketwahl als auch vor dem Kopieren neuer gebündelter Inhalte. Damit werden
neue gebündelte Standardthemes und gegebenenfalls gebündelte Plugins bei
Core-Updates übersprungen. Bereits vorhandene Themes werden weder gelöscht
noch von ihren normalen eigenen Updates ausgeschlossen. Eine bewusste
Installation durch Administratoren bleibt möglich.

Ein Theme kann diese vor dem Updatebootstrap benötigte Konfiguration nicht
zuverlässig selbst setzen. Skye zeigt deshalb ihren tatsächlichen Status in
der Einstellungsseite, bearbeitet aber weder wp-config.php noch Coredateien.

## Gefilterte Stylesheets

Am 26.12.2026 auf dem Stand von `e8bf575` stellte Skye beim Einbetten die
Druckbedingung einer zuvor auf Bildschirm umgestellten Datei wieder her.
Bei der verzögerten Ausgabe wandelte es auch einen Link mit fremder ID
in einen Preload um. Beide Gegenproben scheiterten mit WordPress 6.8.12
und 7.1.4. Die gemeinsame Prüfung verwendet die
[native Linkausgabe](https://developer.wordpress.org/reference/classes/wp_styles/do_item/)
und liest mit der HTML-API die
[Attribute](https://developer.wordpress.org/reference/classes/wp_html_tag_processor/get_attribute/)
und [angrenzenden Inhalte](https://developer.wordpress.org/reference/classes/wp_html_tag_processor/next_token/).

Nach der Korrektur bestanden pro WordPress-Version die 285 Prüfungen der
[statischen Auslieferung](../tests/performance-static-delivery.php) und
die 67 Prüfungen für [Critical CSS](../tests/performance-critical.php).
Mit PHP 8.3.37 liefen jeweils alle 25 PHP-Prüfprozesse durch. Die
Architekturprüfung erfasste 128 Dateien, der Formatter 127 PHP-Dateien.
Regeln und Ausschlüsse blieben unverändert.

Auf der lokalen WordPress-7.1.4-Installation verglich ein temporärer
Testfilter die Ausgabe mit und ohne Inline-Freigabe. Unter Linux prüften
Chromium 156.0.8078.80, Firefox 157.0 und WebKit 27.2 bei 390 und 1440
CSS-Pixeln je 16 Seitenaufrufe ohne JavaScript. Mit geänderter oder
entfernter Medienbedingung sowie bei `type="text/plain"` blieb der Link
identisch. Nur das unveränderte Druckstylesheet wurde bei Freigabe
eingebettet. Die nachfolgenden WordPress-Regeln blieben wirksam.

Der [Browsertest für Critical CSS](../tests/browser-critical.cjs) bestand
in denselben Browsern sowie mit Chrome 159.0.8154.113 und Firefox 157.0
auf macOS 14.8.3. Pro Breite wurde das vollständige Stylesheet einmal
erfolgreich übertragen. In WebKit brach jeweils ein weiterer Versuch
vor Freigabe der Antwort ab. Der WebKit-Lauf auf macOS scheiterte beim
Öffnen der Seite an der Playwright-Einstellung `PushAPIEnabled`.
Der erfolgreiche WebKit-Nachweis gilt für das Linux-Testabbild.

## Primärquellen und tatsächliche Prüfung

Am 04.11.2026 gelesen: [native Abhängigkeitsauflösung](https://developer.wordpress.org/reference/hooks/print_scripts_array/),
[Core-Scriptausgabe und Aliase](https://developer.wordpress.org/reference/classes/wp_scripts/do_item/),
[Script-Metadaten](https://developer.wordpress.org/reference/functions/wp_script_add_data/),
[native Style-Tags](https://developer.wordpress.org/reference/hooks/style_loader_tag/),
[Preload-Records](https://developer.wordpress.org/reference/hooks/wp_preload_resources/),
[Settings API](https://developer.wordpress.org/reference/functions/register_setting/),
[Attachment-URLs](https://developer.wordpress.org/reference/hooks/wp_get_attachment_url/),
[Srcset-Records](https://developer.wordpress.org/reference/hooks/wp_calculate_image_srcset/)
und [Core-Upgrader](https://developer.wordpress.org/reference/classes/core_upgrader/upgrade/).
Die zwei konkreten Konstantengrenzen stehen in den unveränderten offiziellen
Dateien `wp-admin/includes/class-core-upgrader.php` und
`wp-admin/includes/update-core.php` von WordPress 7.1.4.

`tests/performance-static-delivery.php` prüft 52 positive und negative Verträge
mit den echten nativen WordPress-Parsern und Abhängigkeitsregistrierungen.
PHP 8.3.36 mit WordPress 6.8.12 und 7.1.4: bestanden. Die offizielle 6.8.12-Quelle
wurde gegen alle 3230 offiziellen WordPress.org-Dateichecksummen geprüft.
Die komplette bestehende PHP-Regressionsliste einschliesslich des neuen Falls
lief lokal mit 6.8.12 und 7.1.4 grün (je 11 Prozesse). Das ist kein ausgeführter GitHub-CI-Lauf
und kein Browser-/Geräte- oder Lighthouse-Abnahmenachweis.
