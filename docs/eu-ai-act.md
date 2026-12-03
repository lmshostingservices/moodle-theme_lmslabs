# Premium SaaS (theme_lmslabs) and the EU AI Act

Provider's technical analysis by LMS Hosting Services for Premium SaaS v1.6.0 (26 November 2026). This is not legal advice.

## 1. Summary

Premium SaaS is a Moodle theme. It is **not an AI system** under Article 3(1) of Regulation (EU) 2024/1689: it does not infer outputs such as predictions, content, recommendations or decisions from the input it receives. Checked against the v1.6.0 code:

- no request to any AI or large language model service (no AI SDK, no AI endpoint, no Moodle AI subsystem call);
- no AI API keys or other AI credentials stored or asked for, so there is nothing to bring, rotate or leak;
- no learner data sent to any AI service. The only outside request the theme can make is to Google Fonts, and only when a site owner picks a Google font (the default Noto Sans is bundled).

The theme does open AI-powered LMS Labs plugins (for example AI Course Builder and AI Essay Grader). Those plugins carry their own EU AI Act duties and documents. v1.6.0 adds two features that help the site meet its transparency and AI literacy duties wherever those plugins are reached through the theme.

## 2. Classification

| Use case | Classification | Reason |
|---|---|---|
| Theme layout, menus, shortcuts, gradebook display, colour and font choices | Not an AI system | Fixed, rule-based behaviour; no inference (Art 3(1)) |
| Links and menu entries that open AI-powered plugins | Not an AI system; supports the plugins' Art 50(1) disclosure | The theme only navigates; the plugin does the AI work |
| Help centre "Using AI on this site" panel | Supports the deployer's AI literacy measures (Art 4) | Explains responsibility, limits, learner notices and reporting |
| Gradebook and grading routes to AI Essay Grader | Not an AI system; the AI Essay Grader plugin is assessed separately | Annex III 3(b) evaluation duties sit with that plugin, from 2 December 2027 |
| Emotion recognition, proctoring or profiling of learners | Not built and never to be built in the theme | Emotion recognition in education is prohibited (Art 5(1)(f)) |

## 3. Dates that matter (checked 26 November 2026)

| Duty | Applies from |
|---|---|
| Prohibited practices, AI literacy (Art 4) | 2 February 2025 |
| Article 50 transparency | 2 August 2026 |
| Art 50(2) machine-readable marking for generative systems already on the market | 2 December 2026 |
| Annex III high-risk duties (education 3(a) to 3(d)) | 2 December 2027 (Digital Omnibus on AI, in force 27 July 2026) |
| Annex I high-risk duties | 2 August 2028 |

## 4. What v1.6.0 does (feature matrix)

| Duty | Article | Feature in the theme |
|---|---|---|
| People know they are about to use an AI-powered feature | 50(1) (plugin provider), 26(11) (deployer) | An "AI" badge (Moodle Design System Badge, info style, robot icon) on every menu entry and marking button that opens an AI-powered LMS Labs plugin. The badge carries a screen-reader description. |
| Staff have enough AI literacy | 4 | Help centre panel "Using AI on this site": lists each AI-powered plugin installed and what it does, then five plain rules: a named person decides, check every suggestion, known limits (including second-language bias), learners are told, how to report a problem. Shown only when the site has AI-powered plugins. |
| AI-content markers stay visible | 50(2), 50(4) | The theme styles `.ll-ai-note` inside `.ai-generated` or `[data-ai-generated="true"]` containers consistently and never hides them. |
| No hidden data flows | GDPR, Art 13 information | The theme sends nothing to AI services; documented here and in the Help centre panel footer. |
| Site owners can see where AI runs | 13, 26(1) | Bring your own AI is one click away in Admin tools when AI Grader Central Config 1.1.0+ is installed. |

The theme does not add a site-wide AI pause switch, decision logs or human-approval gates. Those belong to each AI plugin (Arts 12, 14, 26(5), 26(6)) and are checked in each plugin's own `docs/eu-ai-act.md`.

## 5. Bring your own API key (BYOK)

Premium SaaS holds no AI keys and makes no AI calls, which is exactly what the LMS Labs BYOK rule asks of every plugin: keys live only in AI Grader Central Config (`local_aiconfig`), entered once for all plugins.

- When AI Grader Central Config 1.1.0 or later is installed, the theme adds **Bring your own AI** (`/local/aiconfig/byok.php`) to the Admin tools menu, with an AI badge. It appears only for people with `local/aiconfig:manage`, and only when that page exists, so nobody sees a link they cannot open.
- That page is where a site chooses, per service (text, images, voice, vision, video), whether AI runs on Moodle AI, the site's own key, or LMS Labs credits. Credits stay available as the no-key option.
- The theme never asks for, stores, displays or forwards an AI key, and never calls the licence server.

## 6. Instructions for site owners (deployers)

1. Keep the AI badges: they cannot be turned off, so learners and staff can always see which entries open AI features.
2. Point staff to Help centre > "Using AI on this site" as part of your AI literacy measures (Art 4), and keep a record that you did.
3. Follow each AI plugin's own instructions for use: human review before results are recorded, learner notices, log retention (at least six months, Art 26(6)) and the plugin's pause switch.
4. Report AI results that look wrong or unfair to support@lmshostingservices.com so the plugin provider can act (Arts 26(5), 72, 73).

## 7. Provider to-do (LMS Hosting Services)

- Keep `classes/local/responsibleai.php` up to date when a new AI-powered LMS Labs plugin ships (add its menu key and its "what it does" string).
- Re-check this document when the Commission's high-risk guidelines are final, and before 2 December 2027.

## Sources

- Regulation (EU) 2024/1689 (AI Act), EUR-Lex.
- Digital Omnibus on AI: adopted 8 July 2026, in force 27 July 2026; Annex III high-risk rules from 2 December 2027, Annex I from 2 August 2028; Art 50(2) for systems already on the market from 2 December 2026.
- European Commission, Guidelines on Article 50 transparency obligations (20 July 2026) and the Code of Practice on Transparency of AI-Generated Content (10 June 2026).
