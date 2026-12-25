=== WBW AI Property Assistant – Chatbot for Property Search, Questions and Leads ===
Contributors: webbuilderwordpress
Tags: real estate, chatbot, ai, property search, leads
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

A floating chat assistant for real estate websites: visitors describe the home they want in their own words, see matching listings as cards, ask questions about a property and send an enquiry or reach an agent – with Claude, an OpenAI-compatible API, Gemini, or no AI at all.

== Description ==
* Floating chat button on every page, only on property pages, or inside any page with [wbw_ai_assistant]
* Searches in natural language: area, property type, buy or rent, budget ("under 50 lakh", "between 40k and 60k", "1.2 crore"), bedrooms and bathrooms
* Shows matching properties as cards with photo, price, area, bedrooms and size
* Answers questions about the property the visitor is looking at (with an AI provider)
* Suggestions by budget and area based on your real listings; never invents prices or features
* Enquiry form inside the chat – saved in WBW Property Inquiry Manager with the property, so your normal follow-up works
* Hand-off to a person: Call and WhatsApp buttons (the listing agent's number on property pages) and the enquiry form
* AI providers: Claude (Anthropic), any OpenAI-compatible Chat Completions API (OpenAI, Azure, OpenRouter, Groq, Mistral, local servers…) and Google Gemini; or Smart Search mode with no AI and no key
* If the AI is unavailable, visitors automatically get Smart Search answers and the error shows on the dashboard
* API keys stay on your server: never shown again in the settings, never sent to the browser; optional WBWAI_API_KEY constant in wp-config.php; "Test the connection" button
* Settings: name, colour, side, welcome message, suggested questions, behaviour instructions, facts about your business, which property data the AI may use (prices, descriptions, addresses, agents, sold/rented)
* Limits per visitor per day, per chat and per month for the whole site, message length and answer length
* Dashboard: messages per day, enquiries, call / WhatsApp taps, AI tokens this month, last error
* Conversations: read saved chats with the properties shown, filter chats with an enquiry or a hand-off, delete one or all
* Privacy: conversations saved only with the visitor's agreement (or always / never), automatic deletion after a set number of days, no IP addresses stored, a clear notice that answers are AI-generated, privacy policy text and a personal data eraser
* Accessible and mobile friendly: keyboard and screen reader support, full-screen chat on phones, loading, error and retry states

Needs WBW Property Manager. Works best with WBW Property Inquiry Manager (enquiries) and WBW Agent and Agency Manager. Free. Activate a free key on https://webbuilderwordpress.com/get-license-key/?product=wbw-ai-assistant. The key works for one month by default (the site owner sets the length); your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until a new key is added.

AI providers are paid services of their own: you pay them for the messages you use. Claude Opus 5.6 needs an Anthropic organization that allows 30-day data retention.

Full tutorial: https://webbuilderwordpress.com/wbw-ai-property-assistant-plugin/

== Installation ==
1. Install and activate WBW Property Manager (and WBW Property Inquiry Manager for enquiries).
2. Plugins → Add New → Upload Plugin → wbw-ai-assistant.zip → Install Now → Activate.
3. Paste your free key in Settings → WBW Licenses → Save & check.
4. Properties → AI Assistant → Settings: the chat works at once in Smart Search mode. To use AI, choose a provider, paste its API key, save and press "Test the connection".

== Frequently Asked Questions ==

= Do I need an AI key? =
No. Smart Search mode is free and understands area, type, buy or rent, budget and bedrooms. An AI provider adds real conversations and answers about properties.

= Can visitors see my API key? =
No. The browser only talks to your own website; your server calls the AI provider.

= How do I keep AI costs under control? =
Set the monthly AI message limit and the per-visitor limits under Settings → Limits, and choose a lower-cost model or effort.

== Changelog ==

= 1.0.0 =
* First release.
