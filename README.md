# 📻 Radio Browser Stations

[![WordPress Plugin](https://img.shields.io/wordpress/plugin/v/lknwp-radio-browser.svg?style=flat-square)](https://wordpress.org/plugins/lknwp-radio-browser/)
[![Downloads](https://img.shields.io/wordpress/plugin/dt/lknwp-radio-browser.svg?style=flat-square)](https://wordpress.org/plugins/lknwp-radio-browser/)
[![Rating](https://img.shields.io/wordpress/plugin/r/lknwp-radio-browser.svg?style=flat-square)](https://wordpress.org/plugins/lknwp-radio-browser/)
[![License](https://img.shields.io/badge/license-GPLv2-blue.svg?style=flat-square)](https://opensource.org/licenses/GPL-2.0)

**Contributors:** [linknacional](https://github.com/LinkNacional)  
**Website:** [linknacional.com.br](https://www.linknacional.com.br/)  
**Tags:** radio, streaming, audio, player, music  
**Tested up to:** 7.2  
**Stable version:** 2.0.0  
**License:** GPLv2 or later  
**Translations:** English / Portuguese (Brazil)

Integrate thousands of online radio stations into your WordPress site with a responsive player and customizable lists.

---

## ✨ Features

- 🌍 **30,000+ Stations:** Access the Radio-Browser.info database with stations from all over the world
- 🎨 **Modern & Legacy Layouts:** Choose the redesigned layout (or the previous one) via the `layout` shortcode attribute
- 🎵 **HTML5 Player:** Modern, responsive audio player with volume controls and an animated audio visualizer
- 🎧 **Live Now-Playing Metadata:** Album cover, song/artist and current audience (listeners) fetched server-side
- ⭐ **Collections:** Favorites and Recents views saved in the browser, plus a "Continue listening" block
- 🌐 **Country, Genre & Language Filters:** Filter stations by country, genre and language, with category pills
- 🔍 **Smart Search:** Find stations by name, country, or genre
- 📊 **Multiple Sorting Options:** Sort by popularity, name, bitrate, or random (ascending or descending)
- 🌓 **Light/Dark Theme:** Built-in theme toggle for the player and the list
- 📱 **Responsive Design:** Works perfectly on desktop, tablet, and mobile
- 🔗 **SEO-Friendly URLs:** SEO-friendly URLs for individual stations
- 🎯 **Simple Shortcodes:** Easy integration with shortcodes on any page
- 🛡️ **Streaming Proxy:** Built-in same-origin proxy so stations that only stream over HTTP still play on HTTPS pages (requires cURL)
- 📈 **Station Statistics:** Shows clickcount and votes from Radio-Browser.info
- ⚡ **Performance:** Station lists cached for 15 minutes per filter combination (`lknwp_radio_list_cache_ttl` filter)
- ⚡ **Fast loading:** Only pages with the shortcodes load the plugin assets

---

## 📝 Description

**Radio Browser Stations** is a complete [WordPress](https://www.linknacional.com.br/wordpress/) plugin to integrate thousands of online radio stations into your site. It connects directly to the [Radio-Browser.info](https://www.radio-browser.info/) database, offering access to over 30,000 radio stations worldwide.

Perfect for music blogs, radio sites, entertainment portals, or any site that wants to offer audio streaming content to visitors. With a responsive design and modern HTML5 player, your users will have an exceptional experience on any device.

---


## ⚙️ How to Use

### 📋 Radio List
```
[radio_browser_list layout="modern"]
```

**Available Parameters:**
- `layout` - Layout to render: "modern" (new layout) or "legacy"/absent (previous layout). To use the modern layout when the attribute is absent, add the filter `lknwp_radio_default_layout` returning `modern` in your theme
- `player_page` - Page where the player is located (default: "player")
- `countrycode` - Filter by country (default: the country of the WordPress locale, e.g. pt_BR → BR; "all" if none matches). Visitors can change it and the choice is remembered per browser.
- `limit` - Number of stations (default: 20)
- `sort` - Sorting: "clickcount", "name", "random", "bitrate"
- `reverse` - Reverse the order: "1" (descending, default) or "0" (ascending)
- `search` - Predefined search term
- `genre` - Pre-select a genre/tag filter (default: "all")
- `hide_country` - Hide country filter (yes/no)
- `hide_limit` - Hide limit field (yes/no)
- `hide_sort` - Hide sort options (yes/no)
- `hide_order` - Hide the order (reverse) button (yes/no)
- `hide_genre` - Hide genre filter (yes/no)
- `hide_search` - Hide search field (yes/no)
- `hide_button` - Hide the submit button (yes/no, legacy layout only)
- `hide_all_filters` - Hide all filters (yes/no)

**Example:**
```
[radio_browser_list player_page="radio-player" layout="modern" countrycode="US" limit="50"]
```

### 🎵 Radio Player
```
[radio_browser_player layout="modern"]
```

### 🚀 Quick Setup
1. Create a **List Page:** Add `[radio_browser_list layout="modern"]`
2. Create a **Player Page:** Add `[radio_browser_player layout="modern"]`
3. Set the `player_page` parameter in the list to point to your player page
4. Publish the pages and start streaming!

---

## 📦 Installation

1. Download the plugin or install directly from the WordPress repository.
2. In the WordPress admin panel, go to **Plugins > Add New**.
3. Click **Upload Plugin** and select the ZIP file (if downloaded).
4. Click **Install Now** and then **Activate Plugin**.
5. Start using the shortcodes immediately - no additional setup required!

---

## 🎯 Use Cases

- 📻 **Radio Sites:** Create a complete online radio portal
- 🎵 **Music Blogs:** Add stations related to your content
- 📡 **Own Radio Station?** Register your stream for free at [radio-browser.info/add](https://www.radio-browser.info/add) and it shows up in the list; the plugin reads the community database
- 🌍 **Entertainment Portals:** Offer a variety of audio content
- 🏢 **Corporate Sites:** Background music for the workplace
- 📰 **News Portals:** Add news radio stations
- 🎓 **Educational Sites:** Educational and cultural stations

---


## 🔧 Minimum Requirements

- WordPress 5.0 or higher
- PHP 8.2 or higher
- Internet connection for streaming
- cURL enabled (for the proxy used by HTTP-only stations on HTTPS pages)
- Enough PHP workers for the number of simultaneous listeners on proxied stations (each listener holds one worker)
- Modern browser with HTML5 audio support

---



## 🌐 External Services

This plugin uses free public services to list and play radio stations. No user data is collected, stored, or transmitted by the plugin.

- **Radio-Browser.info API** — station lists, tags and streaming URLs. Requested by the server when a page renders and by the visitor's browser when filters change. No personal data is sent; the service sees the visitor's IP and user agent, as with any HTTP request. [Terms](https://www.radio-browser.info/) · [Privacy](https://www.radio-browser.info/privacy)
- **Radio station streams** — usually played directly from the station servers by the browser. Stations that only stream over HTTP on HTTPS pages are relayed by the plugin's same-origin proxy (`admin-ajax.php?action=lknwp_radio_stream`): that path uses **your server's bandwidth** and holds **one PHP worker per listener** (requires cURL). Station logos are loaded by the browser from the station servers.
- **Now-playing metadata** — the plugin reads the station's public Icecast/Shoutcast status page (`status-json.xsl`, `status.xsl`, `index.html`) and searches the track on the **iTunes Search API** (`itunes.apple.com`) for the album cover. Only the station URL and track title/artist are sent; no user data.
- **Legacy layout CORS fallback** — when the browser cannot read a station status page directly, the legacy layout may retry through public third-party CORS proxies (`api.allorigins.win`, `corsproxy.io`). Only the station status URL is sent. Use `layout="modern"` to avoid them.

---

## 🧩 External Libraries

### Select2

This plugin uses [Select2](https://select2.org/) as an external JavaScript library to enhance the search and selection experience for radio stations. Select2 provides a modern, responsive, and feature-rich dropdown with search, filtering, and accessibility support, making it easier for users to find and select stations from large lists.

---

## 📖 Documentation & Support

- [Plugin Documentation](https://wordpress.org/plugins/lknwp-radio-browser/)
- [Link Nacional WordPress Specialist](https://www.linknacional.com.br/wordpress/)
- [Support](https://www.linknacional.com.br/wordpress/suporte/)
- [Radio-Browser.info API](https://www.radio-browser.info/)

---


## 📢 Turn your site into a global radio station with over 30,000 live stations!

---