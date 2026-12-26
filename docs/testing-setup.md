# Isolierte WordPress-Testinstallation

`tools/testing/setup-site.py` richtet eine ausdrücklich verwaltete lokale SQLite-Testinstallation ein. Das Werkzeug startet keinen Webserver und greift auf keine bestehende produktive Installation zu. Redis und ACF PRO werden nicht installiert. Die Quellen von WordPress, SQLite Database Integration und optional Classic Editor bleiben unverändert.

## Voraussetzungen und Aufruf

Im Repository-Verzeichnis ausführen. Benötigt werden Python 3.10+, eine echte `.git/`-Verzeichnisstruktur, Symlink-Unterstützung und PHP ab 8.3 mit PDO SQLite, SQLite ab 3.37.0, mbstring, DOM und GD. Linux und macOS werden damit unterstützt; ein fehlendes Werkzeug oder eine fehlende Erweiterung führt zum Fehler statt zu einem übersprungenen Test.

```sh
export SKYE_PHP_BINARY=php
export SKYE_SITE_ROOT="$PWD/.git/runtime/site/wordpress"
python3 tools/testing/setup-site.py --classic-editor
"$SKYE_PHP_BINARY" tests/site-verify.php
"$SKYE_PHP_BINARY" tests/site-verify.php --activate-classic-plugin
"$SKYE_PHP_BINARY" tests/site-verify.php
```

`--classic-editor` installiert das originale Plugin 1.7.0, aktiviert es aber nicht. Die erste Prüfung läuft ohne aktives Classic-Editor-Plugin. Der zweite Befehl aktiviert es ausdrücklich mit konkurrierenden Editorpräferenzen für die folgende Prüfung. Ein erneuter Setup-Lauf schaltet dieses bekannte Testplugin wieder in die inaktive Anfangsphase.

Für die Mindestversion einen eigenen leeren Installationspfad und eine eigene Ergebnisdatei verwenden:

```sh
python3 tools/testing/setup-site.py \
  --root .git/runtime/site-68 \
  --fixture-output .git/runtime/site-68/fixture.json \
  --wordpress-version 6.8.12 \
  --classic-editor
```

Die CI setzt `--php-binary php` beziehungsweise `SKYE_PHP_BINARY`.
`DEFAULT_WORDPRESS` in [setup-site.py](../tools/testing/setup-site.py)
legt den Standard für die lokale Installation und die Browser-, Yoast- und
Polylang-Prüfungen auf **WordPress 7.2** fest. Die PHP-Matrix prüft zusätzlich
6.8.12. Für historische Vergleiche bleibt 7.1.4 ausdrücklich auswählbar.
Bei einem Versionswechsel einen neuen Ordner und eine eigene Ergebnisdatei
angeben. Die Einrichtung lehnt die Wiederverwendung einer Installation
mit einer anderen Version ab.

Vor einem Versionswechsel das [Releasearchiv](https://wordpress.org/download/releases/)
und die Version im Originalarchiv prüfen. Den SHA-256-Wert des geprüften
Archivs eintragen und die expliziten Kombinationen im [Workflow](../.github/workflows/quality.yml)
abgleichen. Die Einrichtung akzeptiert nur die erfassten Versionen.

Anschliessend kann ein eigener Terminalprozess den ausdrücklich lokalen Server starten:

```sh
"$SKYE_PHP_BINARY" -S 127.0.0.1:8973 -t "$SKYE_SITE_ROOT" tests/server.php
```

Die Testkonfiguration verwendet fest `http://127.0.0.1:8973`. Der Serverrouter und die Browserprogramme bleiben eigene Prüfwerkzeuge. Eine abgeschlossene Einrichtung allein belegt keinen Browser-/Geräte- oder MySQL-/MariaDB-Lauf.

## WordPress mit Polylang

Der [Menütest](../tests/menu-terms-native.php) läuft in `tools/testing/run.php`
ohne Polylang. Für den Vergleich mit dem Originalplugin nach dem Build im
Quellcheckout ausführen.

```sh
python3 tools/testing/check-polylang.py --wordpress-version 6.8.12
python3 tools/testing/check-polylang.py --wordpress-version 7.2
```

Der [Prüflauf](../tools/testing/check-polylang.py) erstellt jeweils eine
eigene SQLite-Installation unter `.git/runtime/`. Er lädt das
[Originalarchiv von Polylang 3.9.3](https://downloads.wordpress.org/plugin/polylang.3.9.3.zip)
und prüft vor dem Entpacken dessen SHA-256-Wert. Das Plugin steht unter
GPLv3 oder neuer und bleibt ausserhalb des Themes. Der Test legt Englisch
und Französisch über die [REST-API](https://polylang.pro/documentation/support/developers/rest-api/)
an und verknüpft sechs Seitenpaare über die [Polylang-Funktionen](https://polylang.pro/documentation/support/developers/function-reference/).
Für jede Sprache gibt es ein eigenes Menü.

Jede Variante startet in einem neuen PHP-Prozess. Die Ausgabe enthält
die SQL-Anzahl, die Zahl der Beziehungsabfragen während `parse_query` bzw.
des Menüaufrufs und die geordneten Seiten-IDs bzw. den Hash des Menü-HTML.
Bei einer Abweichung die [Messwerte und Grenzen](testing.md#sprachauflösung-mit-polylang)
prüfen. Das Werkzeug entfernt seine temporäre Installation auch bei Fehlern.
Die geprüften Downloads bleiben für weitere Läufe erhalten.
Der [Workflow](../.github/workflows/quality.yml) führt den Vergleich für
beide WordPress-Versionen unter PHP 8.3 aus.

## WordPress mit Yoast SEO

Für die [Editor- und Metadatenprüfungen](yoast-analysis.md#editor-mit-und-ohne-http-cache)
eine separate Installation mit WordPress 7.2 verwenden. `--yoast`
installiert und [aktiviert](https://developer.wordpress.org/reference/functions/activate_plugin/)
das unveränderte Yoast SEO 28.8. Das Plugin
setzt WordPress ab 7.0 voraus. Das Setup lehnt die Kombination mit 6.8.12
und einen Wechsel des Pluginprofils im selben Verzeichnis ab. Ein erneuter
Aufruf mit demselben Profil ist möglich. Skye aktiviert den Classic Editor
auch ohne das zusätzliche Classic-Editor-Plugin.

Nach dem Build im Quellcheckout mit echtem `.git/`-Verzeichnis ausführen.
Die Browserbefehle verwenden Node 24 mit der separaten Playwright-Installation
1.64.1 und dem dazugehörigen Chromium. `SKYE_PLAYWRIGHT_MODULE` zeigt auf
deren Verzeichnis `node_modules/playwright`. Port 8973 muss für die Dauer
des Tests frei sein.

```sh
export SKYE_SITE_ROOT="$PWD/.git/runtime/yoast/wordpress"
python3 tools/testing/setup-site.py --yoast --root .git/runtime/yoast \
  --fixture-output .git/runtime/yoast.json
php tests/yoast-locale-native.php --require-yoast
php tests/yoast-social-images.php --require-yoast
php tests/yoast-overview-native.php --require-yoast
"$SKYE_TEST_NODE" tests/browser-editor.cjs
(
  php -S 127.0.0.1:8973 -t "$SKYE_SITE_ROOT" tests/server.php >.git/runtime/yoast-server.log 2>&1 &
  server_pid=$!
  trap 'kill "$server_pid" 2>/dev/null || true' EXIT
  curl --silent --show-error --fail --retry 5 --retry-delay 1 --retry-connrefused \
    --max-time 5 --output /dev/null http://127.0.0.1:8973/wp-login.php || exit 1
  kill -0 "$server_pid" || exit 1
  "$SKYE_TEST_NODE" tests/browser-yoast-native.cjs
)
```

`--require-yoast` lässt ein fehlendes Plugin als Fehler auffallen.
Ohne das Plugin prüft der reguläre PHP-Lauf die WordPress-Ausgabe und
das Ausbleiben zusätzlicher Yoast-Felder. Die CI prüft die Originalversion
zusätzlich im Chromium-Job. Das lokale Serverprotokoll kann Anfragen mit
Parametern enthalten und bleibt ausserhalb der hochgeladenen Artefakte.

In der isolierten Yoast-Installation setzt das Setup die
[Update-Transients](https://developer.wordpress.org/reference/functions/set_site_transient/)
für eine Stunde. Sonst fragt WordPress schon beim ersten Admin-Aufruf die
gesperrten externen Update-Dienste ab. Die HTTP- und Mailsperren bleiben
aktiv. Die CI bricht bei neuen PHP-Meldungen in der frischen Installation ab.
Der Testserver erlaubt das Zwischenspeichern versionierter Yoast-Skripte
für fünf Minuten. Die Cache-Regel gilt ausschliesslich im lokalen Testserver.

## Eigentum, Daten und Wiederholung

Alle Setup-Pfade müssen unter diesem Checkout in `.git/runtime/` liegen. Bestehende Fremdverzeichnisse, symbolisch umgeleitete Kontrollpfade, fremde/geänderte WordPress-Konfigurationen und konkurrierende Datenbank-Drop-ins werden abgewiesen. Das Werkzeug löscht keine vorhandene Website und überschreibt keine Originalpakete. Eine Versionsänderung oder eine Änderung generierter Hilfsdateien benötigt einen neuen leeren Testpfad. Ein eigener Marker und der Konfigurationshash erkennen Wiederholungen derselben Einrichtung.

Die neue `wp-config.php` enthält zufällige Salts und wird mit Modus `0600` erstellt. SQLite-Datenbank und Debuglog liegen ausserhalb des Webroots. Automatische Cron-Ausführung und Datei-/Paketupdates sind deaktiviert. Ein eigenes Test-MU-Plugin fängt Mail vor dem Transport ab und sperrt externe WordPress-HTTP-Aufrufe; nur der exakte lokale Testserver-Ursprung bleibt zulässig. Neu geschriebene WordPress-Diagnosen brechen die Einrichtung ab.

Das Theme wird als Symlink auf diesen Quellcheckout eingebunden. `tests/site-fixture.php` installiert die kleine native Datenmenge; ein eigener, nur lokal erzeugter CLI-Adapter aktiviert Skye und weist das native Hauptmenü zu. Ergebnis-IDs stehen standardmässig in `.git/runtime/site-fixture.json`, mit `--fixture-output` in der ausdrücklich genannten privaten Datei. Bestehende Ergebnisdateien eines anderen oder unmarkierten Testpfads werden nicht überschrieben. Konfiguration, Datenbank, Pakete und Zugangsdaten werden nicht ins Repository aufgenommen.

Die Archive werden vor dem Entpacken anhand fester SHA-256-Werte geprüft. Die Extraktion akzeptiert nur sichere relative Paketpfade und reguläre Dateien/Verzeichnisse. Links, verschlüsselte ZIP-Einträge, Traversal und übergrosse Archive werden zurückgewiesen. Das originale `db.copy` des SQLite-Plugins wird bytegleich als `wp-content/db.php` kopiert; seine vorgesehenen Pfad-Fallbacks machen Laufzeitpatches oder Text-Ersetzungen überflüssig. Quelle und Prüfsumme der verwendeten Originalarchive stehen im privaten `provenance.json` der Einrichtung.

## WP-CLI im Administrationskontext

Bei WP-CLI 2.12.0 mit WordPress 7.2 wurden mit `--context=admin` Warnungen
zu leeren globalen Menüarrays bereits beim Bootstrap beobachtet. Sie traten
im Kontrolllauf auch ohne das Projekttheme auf. Prüfe solche Warnungen in
einer Wegwerf-Installation mit dem unveränderten WP-CLI. Vergleiche den
betroffenen Aufruf mit einem lesenden Kontrollbefehl wie
`wp option get stylesheet --context=admin`. Führe diesen auch im normalen
CLI-Kontext aus. Wiederhole die Kontrolle mit einem WordPress-Standardtheme
bei gleicher Core-, PHP- und Plugin-Version.

Lass die Warnung sichtbar und erfasse Standardausgabe, Standardfehlerausgabe
und Exitstatus getrennt. Ein Stacktrace mit `DEBUG_BACKTRACE_IGNORE_ARGS`
zeigt, ob die Meldung vor dem eigentlichen Befehl entsteht. Vergleiche den
Menüstand zum Zeitpunkt der Warnung mit dem Stand nach der Registrierung.
Ermittle die tatsächlich aktive Benutzerrolle zum Zeitpunkt der Warnung.
Prüfe mit dieser Rolle den betroffenen Bildschirm im regulären,
angemeldeten WordPress-Backend.
[WP-CLI-Admin-Kontext in 2.12.0](https://github.com/wp-cli/wp-cli/blob/v2.12.0/php/WP_CLI/Context/Admin.php) ·
[PHP-Stacktrace ohne Argumente](https://www.php.net/manual/en/function.debug-backtrace.php).

## Geprüfte Quellen und Nachweise

Am 26.12.2026 wurde das [Originalarchiv von WordPress 7.2](https://wordpress.org/wordpress-7.2.tar.gz)
mit der [veröffentlichten Prüfsumme](https://wordpress.org/wordpress-7.2.tar.gz.sha1)
und der Versionsangabe in `wp-includes/version.php` verglichen. Das Setup
prüft beim Download und bei erneuter Nutzung den SHA-256-Wert der Tabelle.

Die ursprünglichen Prüfsummen für WordPress 6.8.12 und 7.1.4 stammen vom 03.11.2026. Am 24.12.2026 kam das [Yoast-Originalarchiv](https://downloads.wordpress.org/plugin/wordpress-seo.28.8.zip) hinzu. Die GPLv3-Lizenz steht im Plugin. Das Archiv dient nur der lokalen Prüfung und der CI.

| Paket | Version | SHA-256 |
| --- | --- | --- |
| WordPress | 7.2 | `acacf7a3a824549863e0815ad0f6b2733af8e57483957d44144bf1ba0fa8fc40` |
| WordPress | 7.1.4 | `881e53a4681ff2cd911651b11cccdede5ae477ddf0765af5d6a1a8b219a1d835` |
| WordPress | 6.8.12 | `4bdd6bef38ac46f80acc0d3bf686d96708b5a44dab6bb66a0c97d3c3d740371e` |
| SQLite Database Integration | 3.1.3 | `f6ce35e8419d0b9326221a907627d905e25c2a5ba2afc86492811f14c851efe0` |
| Yoast SEO | 28.8 | `27cc01cb149db7186ef750552a5cc2ae5028933473886e419918af273b075105` |
| Polylang | 3.9.3 | `7174182164b6a1cbedf19f961af733c11342b252c5d9de82b19245c92e8554f6` |
| Classic Editor | 1.7.0 | `7cc7799b0b7d820fbb7528dbff8027c736e52513992416cb37279f44d3d9dd77` |

Lokale Prüfung mit PHP 8.3.36 auf macOS: frische Einrichtung von WordPress 6.8.12 und 7.1.4, Wiederholung, native Themeprüfung ohne aktives Classic-Plugin sowie nach dessen originaler Aktivierung mit konkurrierenden Präferenzen. Die Einrichtung setzt dessen Ausgangszustand bei Wiederholung korrekt zurück. Über beide Installationen wurden 7.106 Originaldateien aus Core und beiden Plugins bytegleich zu ihren Archiven verglichen; die Datenbank-Drop-ins entsprechen ihren jeweiligen Originalvorlagen. Unsichere Root-Pfade und vorhandene Fremdverzeichnisse wurden abgewiesen, ihre Inhalte erhalten. Dies ist kein Nachweis einer bereits gelaufenen CI oder echter Mobilgeräte.

Primärquellen: [WordPress 7.1.4](https://wordpress.org/wordpress-7.1.4.tar.gz), [WordPress 6.8.12](https://wordpress.org/wordpress-6.8.12.tar.gz), [SQLite-Plugin](https://wordpress.org/plugins/sqlite-database-integration/), [SQLite-Originalarchiv](https://downloads.wordpress.org/plugin/sqlite-database-integration.3.1.3.zip), [Classic-Editor-Originalarchiv](https://downloads.wordpress.org/plugin/classic-editor.1.7.0.zip), [Mail-Preflight](https://developer.wordpress.org/reference/hooks/pre_wp_mail/), [HTTP-Preflight](https://developer.wordpress.org/reference/hooks/pre_http_request/).
