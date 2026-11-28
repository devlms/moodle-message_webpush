# Browser notifications for Moodle (message_webpush)

Sends Moodle notifications (graded work, forum posts, due dates, anything Moodle notifies about) to the user's browser as pop-ups, even when Moodle is not open. No app to install and no account with any service: it uses the browser's own push service through the Web Push standard (RFC 8030, 8291, 8292).

## Set it up

1. Site administration > Messaging > Notification settings: turn on **Browser notifications**, then choose which notifications it may send.
2. Site administration > Messaging > Browser notifications: check that the site's push keys are ready. The site makes its own keys (VAPID) the first time; nothing to sign up for.
3. Each user opens Preferences > Notification preferences > Browser notifications > **Manage browsers** in each browser where they want notifications, and presses **Turn on in this browser**.

## Good to know

- **Tested in real browsers:** Firefox (through Mozilla's push service) and Google Chrome (through Google's), automated on Linux against Moodle 5.3: turn on, encrypted push, the notification shown with the right title and text, confirmation back to Moodle, and a second person turning it on in the same browser. Clicking a notification to open Moodle has not been tried in a real browser yet. The encryption also matches the RFC 8291 example byte for byte. Edge and Safari use the same standard but have not been tried yet.
- **Not on iPhone or iPad yet.** Apple only allows web push for sites added to the Home Screen as a web app, which Moodle does not set up.
- **The site needs HTTPS.** Browsers only allow notifications on secure sites.
- **Private by design.** Each notification is encrypted for that one browser. The push service (Google, Mozilla, Microsoft or Apple) passes it on but cannot read it. The site only sends to the push services of the major browsers (list from github.com/pushpad/known-push-services and Apple's documentation); admins can add others. The browser's push address is never shown or logged.
- **"Sent" is honest.** A push service accepts a message even when the browser is closed. So each browser confirms every notification it shows. A browser that has not confirmed one for over 3 days (change it in the settings) stops counting as set up, and the [notification hub](https://github.com/devlms/moodle-message_notifyhub) sends that user's notifications another way. It counts again as soon as it shows one.
- **Shared computers.** A browser belongs to the last person who turned notifications on in it. The page tells users to turn it on only in their own browser.
- Browsers the push service reports as gone (404, 410) are removed. Up to 10 browsers per person.
- Arabic and other right-to-left notifications are shown right to left. Long text is cut to the 4 KB Web Push limit, never inside a character.
- Users' browsers are included in Moodle's privacy export (which browsers, not their keys) and deletion.

Moodle 4.5 to 5.3. English, French and Arabic. Built by DevLMS: https://devlms.com
