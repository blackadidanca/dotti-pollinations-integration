# Dotti x Pollinations: integration evidence

Dotti is the live AI concierge and customer service assistant for
[DANCA Media](https://dancamedia.danca.world/dotti). She staffs the chat
widget on every page of the DANCA Media site and its FirstCall portals:
greeting visitors, explaining the company's campaign services, the
FirstCall creator network, and KINEX, and taking structured service
notes for brand clients, creators, and guardians that are logged and
emailed to the team.

This repo exists as verification evidence for her Pollinations app
showcase submission
([pollinations/pollinations #21927](https://github.com/pollinations/pollinations/issues/21927)).

## How the integration works

- All inference runs through the Pollinations API:
  `https://gen.pollinations.ai/v1/chat/completions`, model alias `openai`.
- The call happens in a server-side PHP endpoint. The browser widget
  talks only to that endpoint; it never sees the Pollinations key.
- The key is loaded at runtime from a private config file stored outside
  the web root and is sent only as a server-side `Authorization: Bearer`
  header. The secrets file is not part of this repo.
- [`dotti-pollinations-call.php`](dotti-pollinations-call.php) is the
  complete brain-call function from the production endpoint, verbatim:
  payload, key loading, the Pollinations request, and her in-voice
  fallback behavior when the upstream is unavailable.

## Model check

Verified against Pollinations' own endpoint
`GET https://gen.pollinations.ai/v1/models/openai` on 2026-12-11:
the alias `openai` resolves to `openai/gpt-5.4-nano` and reports
`"paid_only": false`, so the app runs on grant-eligible models.

[![Made with pollinations.ai](https://raw.githubusercontent.com/pollinations/pollinations/main/packages/ui/src/brand/badge-made-with.svg)](https://pollinations.ai/?ref=badge)
