# Änderungen

## 3.7.0

- Der Build liest die vier Markenfarben für Login und Verwaltung aus dem kompilierten Frontend-CSS. Verwendet Dein Theme noch `--skye-source-*` aus `backend.css`, passe `branding.source` und `branding.colors` in `assets/manifest.json` gemeinsam an. Die Farbwerte müssen in `:root` als eindeutige Hexwerte vorliegen.
- Das Mobilmenü reagiert beim Wechsel von der Desktopansicht auf den ersten Tastendruck. Beim Öffnen bleibt der Platz für das Logo in der Kopfzeile erhalten. Die Scrollsperre reserviert nur dann Platz für eine Scrollleiste, wenn diese vorher Breite beansprucht hat.
- Ändert ein WordPress-Filter die angeforderte CSS-Datei, ihre Version oder die Bedingungen für die Ausgabe, behält Skye den gefilterten Link bei. Das gilt für Critical CSS und die optionale Inline-Ausgabe.
- Der Release-Export bricht ab, wenn das gespeicherte Asset-Manifest vom Ergebnis desselben Builds abweicht. So fällt auch eine veraltete Farbpalette bei gültigen Dateiprüfsummen auf.
- Die Yoast-Prüfung erkennt gemeinsame Uploads auch dann, wenn die öffentliche Startseitenadresse ein Sprachverzeichnis enthält. Die Crawlerprüfung meldet widersprüchliche Indexierungsregeln und vergleicht Rohtext und redaktionellen Text getrennt.
- Die Testinstallation verwendet standardmässig WordPress 7.2. Die Mindestversion bleibt 6.8.12 und wird weiterhin separat geprüft.

## 3.6.3

- Der neue Test mit Polylang 3.9.3 zeigt, wann sich das Vorladen von Taxonomiebeziehungen lohnt. Er vergleicht die SQL-Abfragen, die Reihenfolge der übersetzten Seiten und die Menüausgabe auf Englisch und Französisch. Skye aktiviert das Vorladen nur im Test.
- Der Menütest ohne Sprachplugin prüft, dass der Testfilter passwortgeschützte Seiten auslässt, fehlende Ziele nicht nachlädt und nach einem Abbruch entfernt wird.

## 3.6.2

- Die Editorprüfung vergleicht zwei Seiten mit und ohne HTTP-Cache. Sie wartet auf Yoasts eigene Analyse und meldet fehlgeschlagene Abrufe und JavaScript-Fehler getrennt.
- Die CI prüft mit Yoast SEO 28.8 die Sprachangaben im Seitenkopf und in den REST-Antworten. Die Sprache der Website bleibt unverändert.
- Mit WP-CLI kannst Du die gespeicherten Social-Bildadressen nach einem Formatwechsel prüfen. Das Werkzeug im Quellrepository liest die Bildauswahl für Open Graph und Twitter getrennt und ändert keine Daten.

## 3.6.1

- Im aktiven Seitenbaukasten aktualisiert Skye die Yoast-Analyse auch dann, wenn Du ein Bild in einem ACF-Bildfeld oder einer Galerie auswählst oder entfernst und danach nichts mehr eintippst.

## 3.6.0

- Der Projektstarter `tools/start-project.php` erstellt ein eigenständiges Theme aus einem geprüften lokalen Release-Tag. Die Architekturprüfung erkennt nach einem Merge verbliebene Skye-Textdomains und eine fehlende oder abweichende Registrierung.
- Der Release-Export weist widersprüchliche Theme- und Paketversionen, unvollständige Header und eine unbeabsichtigte Parent-Abhängigkeit vor dem Build zurück.
- Nach einem Website- oder Sprachwechsel im selben Request verwendet Skye die aktuellen Theme-URLs, CDN-Pfade und WebP-Quellen.
- Der Komponentenlader lehnt reservierte Schlüssel im übergebenen Kontext ab. Bestehende Aufrufe mit `name`, `second`, `args` oder `template` auf der obersten Kontextebene müssen auf ein eindeutiges Feld wie `label` oder auf ein verschachteltes Modell wechseln.
- Optionale Skriptpakete benötigen die SHA-256-Werte der geprüften Dateien und eine zusammenhängende Gruppe in der nativen Footer-Reihenfolge. Ältere Pläne ohne Prüfsumme verwenden die einzelnen WordPress-Skripte.
- Critical CSS erhält vollständige Selektorlisten und die erste Deklaration benannter CSS-Layer. Dadurch bleiben die Spezifität verschachtelter Regeln und die Reihenfolge der Layer beim ersten Rendern erhalten.
- Skye aktualisiert die drei gemeinsamen Theme-Einstellungen bei einem WordPress-Sprachwechsel im laufenden Request. Wiederholte Leser im selben Website- und Sprachkontext verwenden dieselben Werte.

## 3.5.2

- Skye übergibt Komponenten die passenden ACF-Zeilenwerte, wenn deaktivierte Zeilen Lücken hinterlassen und das Flexible-Content-Feld vor der Ausgabe formatiert gelesen wurde.
- Die Projektabnahme prüft die erste Darstellung bei langsam eintreffendem HTML, CSS beim Erst- und Folgeaufruf sowie Wischgesten und Bildlegenden. Für Ausgabe, CSS-Auswahl und Bildvorladung verwendet das Projekt dieselben sichtbaren Baukastenzeilen.

## 3.5.1

- Bootstrap 6.0.0-alpha.2 und Terser 5.51.4 beheben die drei Meldungen aus dem npm-Audit.
- Der CSS-Selektorparser verwendet die korrigierte Version 7.1.8.
- Die Quellenwahl im Classic Editor unterstützt auch ACF PRO 6.8.12. Zusätzliche Callbacks im geprüften Validierungsfenster führen weiterhin zur vollständigen nativen Validierung.
- Der Browserlauf ohne JavaScript öffnet auf schmalen Viewports einen Untermenülink und prüft die tatsächliche Zielseite.
- Die Projektabnahme prüft bei ACF-Taxonomien auch gespeicherte Werte und Feldreferenzen. Für Gravity Forms sind getrennte WEBFORM-Prüffälle und die einmalige Weiterverarbeitung aktiver Einträge beschrieben.
- Skyes WebP-Ausgabe und Preload lassen responsive WordPress-WebP-Grössen für denselben Bildausschnitt im Einsatz.
- Die Projektabnahme erfasst auch den Cachevergleich über PHP-FPM, den Zugriffsschutz mit Members, die Formularwährung, eingebettete PDF-Schriften und die Bildausgabe nach Änderungen im Editor.

3.5.1 enthält den folgenden Entwicklungsstand von 3.5.0. Die Hinweise zur
Übernahme gelten für den Wechsel von 3.4.1 auf 3.5.1.

## 3.5.0 – vorbereiteter Quellstand

- Gemeinsame Quellenwahl für Classic Editor und ACF-Baukasten. Beide Entwürfe behalten ihre nativen Speicherwege; der Controller erhält ungespeicherte Inputs und synchronisiert vorhandene TinyMCE-Instanzen. Die eng begrenzte inaktive Validierung verwendet das geprüfte ACF-PRO-6.8.11-Profil ohne Fehlerreset oder Vendoränderung.
- Automatische Yoast-Kopplung an die bereite Quellenwahl. Der originale ACF-Collector bleibt erhalten; semantische Projektionen sind zusätzlich möglich. Keine Score-Schreibzugriffe. Die PHP-Projektion kann Yoasts Bildsuche beeinflussen; Social-Bildprioritäten werden im Projekt geprüft.
- `SourcePublicContext` bindet automatische Auszüge, native öffentliche REST-/Feed-Inhalte und Yoast-Auszugvariablen an die aktive Quelle. Der inaktive ACF-Root wird im öffentlichen Editor-REST vor der Werteaufbereitung ausgeschlossen.
- Native Batch-Abfrage der drei bisherigen Theme-Einstellungen; `get_option()` und gezielte Invalidierung bleiben erhalten.
- Frischer POSIX-Pfadfastpath aus Francesca; bestehende Eingabegrenzen, Aliasprüfung und Windows-Verhalten bleiben erhalten.
- Releaseexport mit engem Git-1.8-Fallback und Ausschluss der internen Quelldokumentation. Der Publisher prüft diesen Ausschluss zusätzlich.
- Generischer öffentlicher Crawleraudit aus Rocketsky und eine SEO-Abnahme mit nativen Yoast-/ACF-Verträgen.

Bei der Übernahme beachten: Ein gebundener Builder fällt bei leerem Inhalt nicht
mehr auf den inaktiven Editor zurück. Eine ausdrücklich gespeicherte Builderwahl
bleibt auch bei verlorenem Feldprofil verbindlich. `components/page/content.php`
ist jetzt der Dispatcher; reine native Editorüberschreibungen gehören nach
`components/page/native.php`. [Quellenwahl und Migration](docs/editor-sources.md).
Öffentliche Builderexporte über REST, Feeds und automatische Auszüge bleiben
ohne gültigen semantischen PHP-Callback leer. Vor dem Merge den Callback und
die Exportwege prüfen. Manuelle Auszüge, explizite SEO-/Social-Beschreibungen
und autorisierte native REST-Edit-Leser behalten ihre nativen Verträge.
[Öffentliche Quellenabgrenzung](docs/public-content-sources.md).

Core- und ACF-Saves bleiben getrennt. Bei direktem POST kann eine spätere
ACF-Ablehnung bereits gespeicherten Coreinhalt nicht zurücknehmen. Die
[Teilupdategrenze](docs/editor-sources.md#grenze-bei-abgelehnten-speicheraufrufen)
ist Teil der Fehlerabnahme; eine gemeinsame Transaktion wird nicht zugesagt.

Herkunft, Projektausschlüsse und tatsächliche Prüfungen:
[Projekt-Learnings 3.5.0](docs/project-learnings-3.5.0.md).

## 3.4.1

- Offene und aktive Adminmenüs behalten die Markenfarben, wenn der Mauszeiger vom Hauptlink ins Untermenü wechselt. Icons, Tastaturfokus und die entsprechenden Adminbar-Zustände sind einbezogen.
- Normale Verwaltungslinks verwenden einen lesbaren Markenton auf weissen und nativen hellgrauen Flächen. Native Löschfarben, Statushinweise und Fokusmarkierungen bleiben erhalten; beide nativen RGB-Variablenformen sind angebunden.
- Die Korrektur baut ausschliesslich auf dem ausgelieferten 3.4.0-Quellstand `b78d1177c18042a2371611a763ffd8f14989aede` auf. Öffentliche Frontendstyles und Loginstyles werden nicht geändert.

## 3.4.0

- Backend- und Loginfarben entstehen aus der bestehenden Websitepalette. Das Login verwendet die vorhandene Logoquelle oder den Websitenamen; Kundenthemes können ihre bereits verwendeten Producer anbinden. Keine zweite redaktionelle Konfiguration und keine Änderung der Authentifizierung.
- Kleine eigene Backend-/Loginstyles statt vollständigem Frontend-CSS. Automatische Text-, Fokus- und Kontrolltöne berücksichtigen helle Markenfarben sowie dunkle Websitehintergründe; native Auswahlmarkierungen und deaktivierte Controls bleiben erhalten.
- Lokale Assetquellen werden auch bei Request-Cachetreffern gegen frische Pfad-, Root- und Descriptoridentitäten geprüft. Gemeinsame begrenzte Pfadauflösung verwirft extern ausgetauschte Zwischenverzeichnisse und Symlink-Escapes.
- Explizite metadatenbasierte Auswahl kleinerer responsiver Bildkandidaten. Die bisherige Rocketsky-Logoentscheidung ist als eigene API verfügbar; andere Bilder werden nicht automatisch umgeschrieben.

Verträge: [Backend-Branding](docs/backend-branding.md), [lokale Quellgrenzen](docs/security.md) und [Bildkandidaten](docs/media.md). Die Formular- und Medienverträge aus dem vorbereiteten Stand 3.3.0 sind enthalten. Node 14.21.3/npm 6.14.18 und die getrennten Originalpakete bleiben erhalten. Kundenübernahmen und ihr tatsächlicher Rollout werden im jeweiligen Projekt dokumentiert.

## 3.3.0 – vorbereiteter Quellstand

Basis: Skye 3.2.2, Commit `d2685a3b7acbc65e67f5d607b23f9c41a967350a`. Die folgenden Verträge wurden im Quellstand `cebddb5` vorbereitet und sind in 3.4.0 enthalten. Kundenübernahmen werden separat geprüft.

- Formularadapter erhalten native Honeypots bytegleich. In Buttonfragmenten bekommen ausschliesslich tatsächliche Submitter die Buttonklassen; begleitende Sicherheitsfelder und Scripts bleiben unverändert.
- Progressive Formular-CSS-Auslieferung verweigert zusätzliche Render-/Script-Produzenten und prüft deren Registrierung vor der Head-Ausgabe erneut. Vollständiges GF-Basic und der native Honeypot-Fallback bleiben erhalten.
- Eine explizite WebP-Preload-API bereitet Hinweise aus den bereits vorhandenen Medienalternativen vor. Keine Seiten-/Hero-Erkennung und keine Bildkonvertierung beim Rendern.

Die übertragbaren Verträge sind in [Formulare](docs/forms-native-contracts.md) und [responsive WebP-Vorladungen](docs/responsive-image-preloads.md) beschrieben. Tatsächliche Quellprüfungen und offene Integrationsabnahmen werden dort getrennt geführt. Bestehende Kunden-Forks werden nicht automatisch aktualisiert; eine Übernahme benötigt einen gezielten Merge und erneute Projektprüfung.
