# Antispam for Magento 2

**Sembricks_Antispam**: stop bot registrations and spam on your Magento forms. There is no CAPTCHA, and your customers have nothing to do.

Fake customer accounts with a link or a crypto pitch as the name, contact forms full of spam, newsletter lists filled with bot addresses: most of it comes from simple bots that post forms automatically. This module stops them with three invisible checks:

- **Honeypot field.** A text field that people never see. Bots fill in every field they find; a submission with this field filled in is rejected.
- **Time check.** Nobody fills in a registration form in under 3 seconds. Submissions that come in faster, or from clients that do not run JavaScript, are rejected.
- **Name blocklist.** Rejects registrations and contact messages whose name contains a term such as `http`, `www.`, `usdt` or `binance`.

It protects these forms:

| Form | Honeypot | Time check | Name blocklist |
|---|---|---|---|
| Customer registration | ✓ | ✓ | first and last name |
| Contact Us | ✓ | ✓ | name |
| Newsletter subscription | ✓ | ✓ | – |

A blocked submission gets a generic error message ("Your submission could not be completed"), so a bot does not learn which check caught it. Every blocked submission can be logged.

On the shop where it was first built, it blocked more than 11,000 bot registrations in its first two months, almost all with a link in the name field.

## Requirements

- Magento Open Source / Adobe Commerce 2.4.x
- PHP 8.1 – 8.5
- A Luma-based storefront theme (Luma, Blank or a theme derived from them)

## Installation

```bash
composer require sembricks/module-antispam
bin/magento module:enable Sembricks_Antispam
bin/magento setup:upgrade
bin/magento setup:di:compile            # production mode only
bin/magento setup:static-content:deploy # production mode only
bin/magento cache:flush
```

Or copy the repository contents to `app/code/Sembricks/Antispam` and run the same `bin/magento` commands.

## Configuration

**Stores > Configuration > Customers > Antispam** (per website)

| Setting | Default | |
|---|---|---|
| General > Enabled | Yes | |
| General > Protect Forms | all three | Choose which forms to protect |
| General > Log Blocked Submissions | Yes | Form, reason, IP and email address in `var/log/sembricks_antispam.log` |
| Checks > Honeypot Field | Yes | |
| Checks > Honeypot Field Name | `sb_extra_info` | Avoid names browsers autofill, such as `email`, `phone` or `url` |
| Checks > Minimum Seconds to Fill In | 3 | 0 switches the time check off |
| Checks > Name Blocklist | `http`, `www.`, `://`, `binance`, `coinbase`, `usdt`, `blogspot`, ` btc ` | One term per line, not case sensitive |

Flush the cache after changing settings, because the fields are part of cached pages.

In the blocklist, spaces around a term count: ` btc ` only matches the separate word "btc", not a name that merely contains those letters.

## How it works

- The honeypot and timer fields are added to the `form.additional.info` container of the registration and contact forms. The newsletter form has no such container, so there a small script adds them.
- The script fills the timer field with the number of seconds since the page started loading. On submit, an observer on the form's controller (`controller_action_predispatch_*`) checks the fields before the controller runs. A blocked submission is sent back to the form with the error message.
- If a form is posted **without** the timer field at all, for example a form from a custom theme template that does not render the `form.additional.info` container, the time check is skipped rather than blocking real customers. The honeypot and the blocklist still apply.

## Log

```
[2026-12-23T10:15:02.123+00:00] sembricks_antispam.INFO: blocked registration (name-blocklist:http) ip=203.0.113.7 email=bot@example.com
```

Reasons: `honeypot`, `no-timer` (no JavaScript), `too-fast:<n>s`, `name-blocklist:<term>`. The log contains IP and email addresses; switch logging off if your privacy policy requires it.

## Known limitations

- **Hyvä themes** are not supported yet.
- Registrations through the REST or GraphQL API, and accounts created after checkout, are not checked.
- Visitors with JavaScript switched off cannot submit the protected forms while the time check is on. Set *Minimum Seconds to Fill In* to 0 if that matters for your shop.
- This module stops automated bots, not people who spam by hand. For those, combine it with Magento's built-in reCAPTCHA.

## Uninstall

```bash
bin/magento module:disable Sembricks_Antispam
composer remove sembricks/module-antispam
bin/magento setup:upgrade
bin/magento cache:flush
```

## Support

Found a bug or have a question? Open an [issue](https://github.com/SemBricks/magento2-antispam/issues).

## License

[MIT](LICENSE) © [SemBricks](https://sembricks.com)
