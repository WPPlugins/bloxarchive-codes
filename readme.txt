=== BloxArchive: Game Codes for Roblox ===
Contributors: bloxarchive
Tags: roblox, promo codes, game codes, gaming, rewards
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show working promo codes and rewards for Roblox games on your site. The list keeps itself up to date.

== Description ==

Codes for Roblox games stop working all the time, and a post with old codes sends readers away. This plugin puts a code list on your page that updates itself: new codes appear, dead codes disappear, and you do not have to edit the post.

Pick a game in the block editor or use a shortcode. Each code comes with its reward and a copy button. The codes come from [BloxArchive](https://bloxarchive.com/), a site that tracks codes for thousands of Roblox games and compares several sources before it calls a code confirmed.

= What you get =

* A "Roblox Game Codes" block with a game search, and a shortcode for the classic editor and page builders.
* Confirmed codes first, then new codes that are still being checked, each marked as such.
* For a game without codes, the free rewards it gives without one, when it has any.
* Code lists, rewards and buttons in 14 languages: English, Turkish, Spanish, Portuguese (Brazil), Indonesian, German, French, Russian, Polish, Vietnamese, Thai, Italian, Japanese and Korean.
* Light and dark colors, or colors that follow the visitor's device.
* The codes are in the HTML of your page. Your visitors load nothing from another site.

= Without and with an API key =

The plugin works right after you activate it. No account, no key and no link to us is needed. In that case BloxArchive sends the first few codes of a game, for a few different games a day (5 codes and 5 games when this version was released).

With a free API key BloxArchive sends every code, for many more games a day. BloxArchive gives keys to sites that link to it. The plugin can show that link for you, and you can mark it as nofollow. The link is off until you turn it on.

= Shortcode =

`[bloxarchive_codes game="blox-fruits-codes"]`

* `game`: the last part of the game's address on bloxarchive.com, or the whole address.
* `max`: how many codes to show, 1 to 100. Default 10.
* `locale`: en, tr, es, pt-br, id, de, fr, ru, pl, vi, th, it, ja or ko. Default: the plugin setting.
* `theme`: light, dark or auto. Default: the plugin setting.

This plugin is not made, sponsored or approved by Roblox Corporation. Roblox is a trademark of Roblox Corporation.

== External services ==

This plugin gets its codes from BloxArchive (https://bloxarchive.com), a service run by the makers of this plugin. It cannot show codes without it.

Your server, not your visitor's browser, sends a request in these cases:

* A page with a code list is opened and the copy kept on your site is older than two hours (one hour with an API key), or there is no copy. The request has the game, the language, the address of your site's home page and the plugin's version. If you entered an API key, it has the key.
* Someone who can edit posts searches for a game in the block. The request has the search text, the language, the address of your site's home page and the plugin's version.

Nothing is sent when you only activate the plugin. No data about your visitors is sent, and the plugin sets no cookies.

BloxArchive keeps a record of these requests for up to 30 days (site address, game, result, plugin version) and a count of requests per site, to apply the limits.

* Conditions for the code service: [bloxarchive.com/developers](https://bloxarchive.com/developers)
* Terms of use: [bloxarchive.com/terms](https://bloxarchive.com/terms)
* Privacy policy: [bloxarchive.com/privacy](https://bloxarchive.com/privacy)

== Installation ==

1. Install and activate the plugin.
2. Edit a post, add the "Roblox Game Codes" block and search for a game. In the classic editor, use the shortcode.
3. Optional: under Settings > BloxArchive Codes choose the language and the colors, turn on the source link or enter an API key.

== Frequently Asked Questions ==

= Do I have to link to BloxArchive? =

No. The plugin works without a link and shows none until you turn it on.

= How do I get a free API key? =

Turn on the source link under Settings > BloxArchive Codes, publish a page with a code list, and enter the address of that page on [bloxarchive.com/developers](https://bloxarchive.com/developers). You get the key right away and paste it into the settings.

= What happens if I remove the link later? =

The key belongs to sites that link to BloxArchive. It gives a warning first and stops after 7 days without a link. Your pages keep working, within the limits without a key.

= How fresh are the codes? =

Your site asks for a game again after two hours, or after one hour with an API key. The list shows the day the codes were last checked.

= I see a note instead of codes =

Only editors see that note, and it says what is wrong: for example that the daily number of games is reached. Visitors see nothing in its place.

= My page cache keeps old codes =

A page cache keeps the whole page, with the codes in it. Set its lifetime to a few hours for pages with code lists.

== Screenshots ==

1. A code list on a page.
2. The block in the editor.
3. The settings: language, colors, the optional source link and the optional API key.

== Changelog ==

= 1.0.0 =
* First version.

== Upgrade Notice ==

= 1.0.0 =
First version.
