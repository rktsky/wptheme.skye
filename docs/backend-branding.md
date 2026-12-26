# Markenfarben im Backend und Kundenlogo im Login

Ab Skye 3.4 übernimmt die WordPress-Verwaltung die vorhandene Websitepalette. Primäre Buttons, aktive Menüeinträge, Fokuszustände und weitere native Bedienelemente verwenden die Markenfarben. Das Login zeigt das Kundenlogo und verlinkt auf die Website. Fehlt ein gültiges Bild, erscheint der Websitename.

Es gibt keine zweite redaktionelle Farbeinstellung und keine separate Logoauswahl für den Login. Authentifizierung, Formularfelder, Rollen, Fehlerhinweise und gespeicherte Benutzer-Farbschemata bleiben unter WordPress-Kontrolle. Das Branding schreibt keine Optionen oder Benutzermetadaten. Die Backend-Styles werden nicht im öffentlichen Frontend geladen.

## Farbquelle und Build

Der Build liest die vier Markenfarben aus dem kompilierten `main.css` und
schreibt sie nach `dist/assets.json` unter `_branding.colors`. Die Zuordnung
steht in [assets/manifest.json](../assets/manifest.json). Die Basis verwendet
die [Farbvariablen des Frontends](../assets/styles/general/_colors.scss).

| Rolle | Variable im Frontend |
| --- | --- |
| `primary` | `--skye-accent` |
| `secondary` | `--skye-secondary` |
| `background` | `--skye-background` |
| `text` | `--skye-text` |

Bei der Übernahme in einen Fork zuerst dessen Farbquelle prüfen. Ältere
Versionen haben die Sass-Standardwerte in `backend.css` als `--skye-source-*`
wiederholt. Eine abweichende Projektfarbe im Frontend erreichte damit die
Verwaltung unter Umständen nie. Wer diese Hilfsvariablen noch verwendet,
stellt `branding.source` und `branding.colors` gemeinsam auf die bestehende
Projektquelle um. Die vier Rollen und der PHP-Filter bleiben erhalten.

Der [Extraktor](../tools/build/branding.cjs) liest vor der CSS-Optimierung
höchstens 2 MiB. Er akzeptiert statische Hexwerte in `:root`, auch innerhalb
unbedingter `@layer`. Fehlende, berechnete, bedingte oder widersprüchliche
Werte brechen den Build ab. Das letzte vollständige Manifest bleibt erhalten.
Für Projekte mit dynamischen Farbvarianten die statische Grundpalette
eindeutig zuordnen und Varianten gesondert prüfen.

Ein eigener Publisher kann denselben Extraktor mit seinen Variablen aufrufen.

```js
const {extractBranding} = require('./branding.cjs');
const palette = extractBranding(compiledWebsiteCss, {
	primary: '--project-primary',
	secondary: '--project-secondary',
	background: '--project-background',
	text: '--project-text'
});
// Publish palette as _branding in the existing native assets.json.
```

Die Extraktion verändert die CSS-Ausgabe nicht. WordPress liest zur Laufzeit die fertige Palette aus dem Manifest.

## Logo und Projektadapter

`skye_brand_identity()` liefert die bestehende Identität ohne Bild-HTML. Die Reihenfolge bleibt natives `custom_logo`, danach das bisherige `theme_logo` aus den Themeoptionen. `skye_brand_model()` verwendet denselben Resolver und erhält seinen bisherigen Frontendvertrag.

Verwendet ein Projekt bereits eine andere Logoquelle, bindet ein eigener Adapter deren vorhandenen Producer über `skye_branding_logo` an. Der Filter erhält die bisherige URL und liefert eine öffentliche absolute HTTP(S)-Bild-URL zurück. Die Kundenprojekte können damit ihr bestehendes ACF-Logo oder ihren bereits vorhandenen statischen Logofallback übernehmen. Kein zusätzliches CMS-Feld ist nötig.

`skye_branding_colors` erhält die vier Farben `primary`, `secondary`, `background` und `text`. Ein Adapter muss alle vier als sechsstellige Hexwerte liefern. Unvollständige oder ungültige Werte behalten die nativen WordPress-Farben. Das Login-Logo und sein Textfallback funktionieren unabhängig von einer gültigen Palette.

Skye liest die kleinen Paketstyles `backend.css` und `login.css` aus dem tatsächlichen Parent- beziehungsweise Standalone-Build. Ein Child-Manifest steuert seine eigene Palette, ersetzt diese Paketstyles aber nicht versehentlich durch das vollständige Frontend-CSS.

## Ausgabe und Grenzen

Native Enqueue- und Login-Hooks übernehmen die Auslieferung. Die Palette wird als begrenzte CSS-Variablen ergänzt. Logo-URLs werden weder heruntergeladen noch in HTML oder Stylesheetpfade umgedeutet; Steuerzeichen, Markup, Zugangsdaten und fremde Protokolle sind nicht zulässig. Die Login-Styles ändern keine Form-Actions, Nonces oder Authentifizierungsprüfungen.

Buttontext und Linktöne werden anhand der WCAG-sRGB-Luminanz auf mindestens 4,5:1 geprüft beziehungsweise angepasst. Für die weisse native Loginform gibt es eigene lesbare Text-/Linktöne; sie übernimmt nicht blind die Textfarbe eines dunklen Websitehintergrunds. Fokus und Forced-Colors-Textfallback bleiben sichtbar. Das ersetzt keine vollständige Geräte- oder Barrierefreiheitsabnahme.

### Vollständige native Menüzustände ab 3.4.1

WordPress hält ein offenes Hauptmenü über `li.opensub`, während der Mauszeiger bereits im Untermenü steht. Der Hauptlink selbst ist dann weder `:hover` noch `:focus`. Das Backendstylesheet umfasst deshalb diesen nativen Elternzustand, den direkten LI-Hover, aktuelle Einträge und die dazugehörigen Icons. Die Adminbar erhält die entsprechenden Fokus-, geöffneten Eltern- und Untermenüzustände. Sichtbarkeit, Ereignisbehandlung und Positionierung bleiben bei Core.

Gewöhnliche Links verwenden bewusst nur die Spezifität der nativen `a`- beziehungsweise `a:hover/:active/:focus`-Regeln. Höher spezifische Core-Regeln für Löschaktionen, Statusmeldungen und ausgewählte Tabs bleiben wirksam. Es gibt keine globale Entfernung von Outline oder Boxshadow. Die nativen WordPress-Farbvariablen einschliesslich `--wp-admin-theme-color-rgb` und `--wp-admin-theme-color--rgb` verwenden denselben geprüften Verwaltungston.

Core 6.8 verwendet auch für normale Linkbuttons noch feste Farben. Ein begrenzter Farb-Fallback nimmt Löschaktionen und deaktivierte Controls ausdrücklich aus. Nur unter der nativen `branch-6-8`-Klasse erhält der bestehende 2px-Fokusschatten diesen Ton; neuere Core-Zweige behalten ihre native variablenbasierte Geometrie.

Die zusätzlichen `admin-link`- und `admin-link-hover`-Tokens erreichen mindestens 4,5:1 auf Weiss, `#f0f0f0` und `#f0f0f1`; die vorhandenen Website- und Loginfarben bleiben erhalten. Das Paket wird weiterhin über die native Abhängigkeit `colors` nach dem tatsächlich gewählten Farbschema geladen. Es registriert kein zweites Farbschema und schreibt keine Benutzerpräferenz.

## Abnahme auf der Website und in WordPress

1. Ändere in einer Testkopie nur die Primärfarbe des Frontends. Vergleiche
   das neue Manifest mit der Ausgabe bei schmaler und breiter Ansicht.
   Die [Browserprüfung](../tests/browser-palette.cjs) normalisiert die
   berechneten [CSS-Variablen](https://www.w3.org/TR/css-variables-1/)
   auch bei Kurzschreibweisen. [Critical CSS](../tests/browser-critical.cjs)
   muss schon vor dem Eintreffen des vollständigen Stylesheets dieselben
   Grundfarben liefern.
2. Öffne den Login und folge dem [Link zur Passwort-Hilfe](https://developer.wordpress.org/reference/functions/wp_lostpassword_url/).
   Vergleiche die Farbe des jeweiligen Primärbuttons, das Linkziel der
   Wortmarke und das tatsächlich geladene Bild. Entferne das Testlogo und
   prüfe den Websitenamen auf beiden Formularen.
3. Prüfe in der Werkzeugleiste den [Aktualisierungszähler](https://developer.wordpress.org/reference/functions/wp_admin_bar_updates_menu/)
   und den Tastaturfokus auf einem Link mit SVG. Das Symbol muss zusammen
   mit dem Text die Vordergrundfarbe wechseln. Kontrolliere auch geöffnete
   Untermenüs, Löschaktionen und Statusmeldungen.

Der [PHP-Test](../tests/branding-native.php) prüft die WordPress-Registrierung
und berechnet die Kontraste unabhängig. Der [Browsertest](../tests/browser-branding.cjs)
öffnet die echten Anmeldeformulare der isolierten Installation. Für die
Werkzeugleiste verwendet er vorbereitetes Markup, die unveränderten
Core-Styles für Fresh, Modern und Blue sowie zwei Testpaletten. Prüfe in
einem Fork zusätzlich die tatsächlich registrierten Einträge mit der
vorgesehenen Benutzerrolle.

Primärquellen: [Admin-Assets](https://developer.wordpress.org/reference/hooks/admin_enqueue_scripts/), [Login-Assets](https://developer.wordpress.org/reference/hooks/login_enqueue_scripts/), [native Inline-Styles](https://developer.wordpress.org/reference/functions/wp_add_inline_style/), [Login-Link](https://developer.wordpress.org/reference/hooks/login_headerurl/), [zugänglicher Login-Text](https://developer.wordpress.org/reference/hooks/login_headertext/), [WCAG-Kontrastberechnung](https://www.w3.org/TR/WCAG22/#dfn-relative-luminance). API- und Quellprüfung am 05.11.2026; tatsächliche Läufe stehen im [Prüfnachweis](testing.md).
