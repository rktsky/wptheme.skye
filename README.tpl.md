# {{title}}

Eigenständiges WordPress-Theme auf Basis von [Skye](https://github.com/rktsky/wptheme.skye).

## Entwicklung

Verwende die in `.nvmrc` und `package.json` festgelegten Versionen von Node und npm.

```sh
npm ci --ignore-scripts
npm run build
npm run watch
```

Der Watch-Prozess ist für die lokale Entwicklung vorgesehen. Für die Installation braucht das Theme die vollständige Ausgabe unter `dist/`. ACF PRO und Redis bleiben separate Installationen.
