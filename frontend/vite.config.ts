/// <reference types="./types" />

import { sentryVitePlugin } from "@sentry/vite-plugin";
import { tanstackRouter } from "@tanstack/router-plugin/vite";
import legacy from "@vitejs/plugin-legacy";
import { default as react } from "@vitejs/plugin-react";
import { fileURLToPath, URL } from "node:url";
import * as path from "path";
import { defineConfig, loadEnv, normalizePath, UserConfig } from "vite";
import { nodePolyfills } from "vite-plugin-node-polyfills";
import { viteStaticCopy } from "vite-plugin-static-copy";
import symfonyPlugin from "vite-plugin-symfony";

const pdfjsDistPath = path.dirname(require.resolve("pdfjs-dist/package.json"));
const wasmDir = normalizePath(path.join(pdfjsDistPath, "wasm"));

export default defineConfig(({ mode }: UserConfig): UserConfig => {
  process.env = mode ? { ...process.env, ...loadEnv(mode, process.cwd()) } : {};

  return {
    cacheDir: process.env.VITE_CACHE_DIR ?? "node_modules/.vite",
    css: {
      postcss: {
        map: true,
      },
    },
    plugins: [
      viteStaticCopy({
        targets: [
          {
            src: wasmDir,
            dest: "",
          },
        ],
      }),
      nodePolyfills(),
      // Espace rédacteur (FIP6)
      tanstackRouter({
        target: "react",
        autoCodeSplitting: true,
        generatedRouteTree: "./src/apps/agent/fip6/routeur/routeur-fip6.gen.ts",
        routesDirectory: "./src/apps/agent/fip6/routes/",
      }),
      // Espace Forces de l'ordre (FDO)
      tanstackRouter({
        target: "react",
        autoCodeSplitting: true,
        generatedRouteTree: "./src/apps/agent/fdo/routeur/routeur-fdo.gen.ts",
        routesDirectory: "./src/apps/agent/fdo/routes/",
      }),
      // Espace Public
      tanstackRouter({
        target: "react",
        autoCodeSplitting: true,
        generatedRouteTree: "./src/apps/public/routeur/routeur-public.gen.ts",
        routesDirectory: "./src/apps/public/routes/",
      }),
      // Espace requérant
      tanstackRouter({
        target: "react",
        autoCodeSplitting: true,
        generatedRouteTree:
          "./src/apps/requerant/routeur/routeur-requerant.gen.ts",
        routesDirectory: "./src/apps/requerant/routes/",
      }),
      legacy({
        // Doc https://github.com/vitejs/vite/tree/main/packages/plugin-legacy
        //targets: ['defaults', 'not IE 11'],
        modernTargets: ["firefox>=89", "chrome>=89"],
        polyfills: ["es.promise.finally", "es/map", "es/set", ""],
        modernPolyfills: true,
        renderLegacyChunks: false, // Pas besoin puisqu'on est ESM **only**
      }),
      symfonyPlugin({
        originOverride: "https://mon-indemnisation.justice.gouv.dev",
        stimulus: false,
      }),
      react(),
      // Publication des sources vers Sentry (uniquement si l'env var VITE_SENTRY_AUTH_TOKEN est définie)
      ...(process.env.VITE_SENTRY_AUTH_TOKEN
        ? [
            sentryVitePlugin({
              org: "betagouv",
              project: "mon-indemnisation-justice",
              url: process.env.VITE_SENTRY_URL || "",
              authToken: process.env.VITE_SENTRY_AUTH_TOKEN,
              release: {
                name: process.env.VITE_MIJ_VERSION || "dev",
              },
              sourcemaps: {
                // As you're enabling client source maps, you probably want to delete them after they're uploaded to Sentry.
                // Set the appropriate glob pattern for your output folder - some glob examples below:
                filesToDeleteAfterUpload: [
                  "./**/*.map",
                  ".*/**/public/**/*.map",
                  "./dist/**/client/**/*.map",
                  "./build/**/client/**/*.map",
                ],
              },
            }),
          ]
        : []),
    ],
    resolve: {
      alias: [
        {
          find: "@",
          replacement: fileURLToPath(new URL("./src", import.meta.url)),
        },
        {
          find: "@common",
          replacement: fileURLToPath(new URL("./src/common", import.meta.url)),
        },
        {
          find: "@fdo",
          replacement: fileURLToPath(
            new URL("./src/apps/agent/fdo", import.meta.url),
          ),
        },
        {
          find: "@fip6",
          replacement: fileURLToPath(
            new URL("./src/apps/agent/fip6", import.meta.url),
          ),
        },
        // pdfjs-dist >= 6 utilise des API récentes (ex : Map.prototype.getOrInsertComputed) non supportées par tous les
        // navigateurs : on force le build "legacy", i.e. "polyfillé"
        {
          find: /^pdfjs-dist$/,
          replacement: path.join(pdfjsDistPath, "legacy/build/pdf.mjs"),
        },
        {
          find: /^pdfjs-dist\/web\/pdf_viewer\.mjs$/,
          replacement: path.join(pdfjsDistPath, "legacy/web/pdf_viewer.mjs"),
        },
      ],
    }, // TODO retirer la console et le debugger au build https://github.com/vitejs/vite/discussions/7920#discussioncomment-2709119
    oxc: {
      target: "esnext",
    },
    assetsInclude: ["*.pdf"],
    build: {
      target: "esnext",
      modulePreload: false,
      sourcemap: true,
      minify: mode === "production",
      emptyOutDir: false,
      // Voir https://rolldown.rs/reference/
      rolldownOptions: {
        input: {
          // Espace public
          public: "./src/apps/public/public.tsx",
          "public/tester_mon_eligibilite":
            "./src/apps/public/tester_mon_eligibilite.tsx",
          // Espace requérant
          "requerant/dossier/tester_mon_eligibilite":
            "./src/apps/requerant/dossier/tester_mon_eligibilite.tsx",
          "requerant/dossier/inscription":
            "./src/apps/requerant/dossier/inscription.tsx",
          "requerant/dossier/connexion":
            "./src/apps/requerant/dossier/connexion.tsx",
          requerant: "./src/apps/requerant/requerant.tsx",
          // Espace agent FIP6
          "agent/fip6": "./src/apps/agent/fip6/fip6.tsx",
          // Espace agent FDO
          "agent/fdo": path.join(__dirname, "./src/apps/agent/fdo/fdo.tsx"),
        },
      },
    },
    server: {
      host: "0.0.0.0",
      allowedHosts: true,
    },
  };
});
