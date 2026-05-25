# Facebook Login API

Minimal PHP implementation of a Facebook login flow.

## What it does

- Uses the Facebook JS SDK on the client
- Sends the `accessToken` to a PHP endpoint
- Validates the token with Facebook server-side
- Fetches the profile with `id`, `name`, `email`, and `picture`
- Stores the authenticated user in `$_SESSION`

## Setup

1. Copy `.env.example` to `.env`
2. Set your Facebook App ID and App Secret
3. Point your web server at the `public/` directory
4. Make sure PHP sessions and cURL are enabled

## Where To Get The App ID And Secret

1. Go to the Meta for Developers dashboard and open your app at https://developers.facebook.com/.
2. Open `Settings` then `Basic`.
3. Copy the `App ID` value.
4. Click `Show` next to `App Secret` to reveal the secret.
5. Put both values in `.env`, not in committed source code.

Do not commit real credentials to Git. Keep them in `.env` only.

## Endpoints

- `POST /api/login.php`
- `GET /api/me.php`
- `POST /api/logout.php`

## Request shape

`POST /api/login.php`

```json
{ "access_token": "..." }
```

## Response shape

Success:

```json
{
  "success": true,
  "user": {
    "id": "123",
    "name": "Jane Doe",
    "email": "jane@example.com",
    "picture": "https://..."
  }
}
```

## Review Cadence

Meta does not run a simple "once per year for every app" review in the same way for all apps. In practice:

- You will be reviewed when you request permissions or features that need App Review.
- You may also be asked to complete a periodic compliance check or re-check if Meta requests it from the dashboard or email.
- If you only use basic login and public profile, the review burden is usually much lighter than apps that request extended permissions.

Treat this as an operating rule: check the Meta dashboard and your developer email regularly, and expect review requirements to change over time.

## What To Prepare For Review

When you submit or re-submit for review, prepare:

- A short description of the app and the exact feature that uses Facebook login.
- A clean screencast showing the full end-to-end flow.
- Test credentials or a test account if the reviewer needs to sign in.
- Exact steps for the reviewer to reach the Facebook login screen.
- The permissions you are asking for and why each one is needed.
- A privacy policy URL and data deletion instructions if the app is going live.
- A working public URL or staging URL that the reviewer can open.

Keep the demo simple. Show only the path the reviewer needs to confirm the permission is genuinely used.

## If Review Fails

If Meta rejects the review:

- Read the rejection reason carefully and fix only that issue first.
- Update the screencast if it did not show the full flow, the correct account, or the actual use of the permission.
- Remove unnecessary permissions from the request if they are not truly needed.
- Confirm the app is not still relying on hardcoded test values or local-only URLs.
- Re-submit with the revised notes and evidence.

If the rejection is about missing business or platform verification, complete that first before submitting again.
