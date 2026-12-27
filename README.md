# Ad Slots, for Craft

Ad Slots lets you put your own banners in named places on a Craft site, such as a sidebar or the top of an article, and see how often each one was shown and clicked. You add ads in the control panel, give each a slot name, a link and optional start and end dates, and print a slot in a template with one line.

It keeps two small tables: your ads, and a count of impressions and clicks for each ad for each day. It stores no IP address, no User-Agent and no cookie, and it makes no call to an outside server.

## Requirements

- Craft CMS 5.0 or later
- PHP 8.2 or later

Tested on MySQL 8.0, MariaDB 10.11 and PostgreSQL 16.

## Install

From the Plugin Store, search for "Ad Slots", or from a terminal in your Craft project:

```
composer require urgesta/craft-ad-slots
php craft plugin/install urgesta-ad-slots
```

## Add an ad

Open Ad Slots in the control panel and choose New ad.

- **Slot**: the name you will print in a template, lower case letters, digits and hyphens, such as `sidebar`.
- **Type**: Image (choose a file from your assets and write its alt text) or HTML (admins only).
- **Link**: where a click goes. It must start with `http://` or `https://`, or be a path on your site that starts with one slash.
- **Start date and end date**: optional. The ad shows from the start date to the end date, both days included.
- **Enabled**: a switch to take an ad out without deleting it.

## Show a slot

```twig
{{ craft.adSlots.show('sidebar') }}
```

It prints one live ad from that slot, or nothing if none is live. By default the ad shown fewest times today goes next, so ads of one slot take turns. For a random pick:

```twig
{{ craft.adSlots.show('sidebar', { mode: 'random' }) }}
```

An image ad prints `<div class="ad-slot ad-slot-sidebar"><a rel="sponsored noopener" target="_blank"><img ...></a></div>`, with the image's width and height and lazy loading. Style it with the `ad-slot` classes.

## Counts

The Ad Slots page lists each ad with its impressions and clicks for the last 30 days. An ad's own page shows the days.

- An impression is counted when a slot prints the ad on a normal page load. Crawlers and monitors, previews, Ajax calls and token requests are not counted.
- A click is counted when a visitor follows the ad's link. The link goes to `/actions/urgesta-ad-slots/click/go?id=12`, which looks up ad 12 and redirects to the address saved on it, and to nowhere else.
- Clicks from crawlers and command line tools still reach the link but are not counted.

## Who may do what

- To let a user who is not an admin manage ads, give them two permissions: "Access Ad Slots" under General, which Craft adds for every plugin with its own section, and "Manage ads" under Ad Slots. Together they let the user open Ad Slots and add, change and delete ads. Admins have both already.
- An image ad can use only an image the user may view in the asset picker: from a volume they have "View assets" on, and if someone else uploaded it, "View assets uploaded by other users" too. If an admin chose an image the user cannot view, the user can still edit the ad's other fields; the image stays and is not shown to them.
- Ads and their counts are shared by all the sites of a multi-site install: a slot shows the same ads on every site that prints it.
- Only admins can write HTML, because HTML ads print as they were saved, and raw HTML on a public page is a power Craft gives only to people who edit templates. A user with "Manage ads" can still switch an existing HTML ad on or off, and change its dates and link, but not its HTML.

## What it does not do

- It does not show an image ad whose file was deleted or has no public URL (a volume without public URLs). That ad is skipped and the slot shows the next live ad.

- It does not sell ads, bill anyone, report to advertisers or show different ads to different visitors. It knows nothing about the visitor.
- It does not count a view on a page that is served from a static cache without Craft running: the slot is printed once when the cache is made. Leave the slot out of cached pages, or load it from a template that is not cached.
- It cannot tell one visitor from another, so one person who reloads a page many times adds many impressions.
- HTML ads are printed as written. The click count works through the Ad Slots link, so an HTML ad is only counted when its own HTML links to it. Use an image ad if you want every click counted.

## Support

Questions and bug reports: open an issue in the plugin's GitHub repository.

## Licence

Craft License. See LICENSE.md.
