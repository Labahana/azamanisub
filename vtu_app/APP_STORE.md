# App Store release checklist — azamanisub

## App Store Connect URLs (after deploy)

| Purpose | URL |
|---------|-----|
| Privacy policy | https://azamanisub.com.ng/privacy-policy.php |
| Terms | https://azamanisub.com.ng/terms-of-service.php |
| Account deletion | https://azamanisub.com.ng/delete-account.php |
| Support | https://azamanisub.com.ng/support.php |

## Build without a Mac (Codemagic)

Config files added:
- [`codemagic.yaml`](codemagic.yaml) — use when Codemagic project root is this `vtu_app` folder
- [`../codemagic.yaml`](../codemagic.yaml) — use when Codemagic root is the parent `azamanisub` folder

### One-time setup

1. Join [Apple Developer Program](https://developer.apple.com/programs/) ($99/year).
2. In [App Store Connect](https://appstoreconnect.apple.com): create app **azamanisub**, bundle ID `com.azamanisub.vtuApp`.
3. Create an **App Store Connect API key**  
   Users and Access → Integrations → App Store Connect API → Generate (App Manager).  
   Download the `.p8` once; save **Key ID** + **Issuer ID**.
4. Sign up at [codemagic.io](https://codemagic.io), add your Git repo.
5. Codemagic → **Teams → Integrations → Developer Portal** → add the API key.  
   Name it exactly **`azamanisub`** (matches `integrations.app_store_connect` in yaml).
6. Set application root to `azamanisub/vtu_app` (or use parent yaml).
7. Start workflow **iOS → TestFlight (azamanisub)**.

Codemagic will fetch signing certificates/profiles via the API key, build the IPA on a cloud Mac, and upload to TestFlight.

When listing, screenshots, and App Privacy are ready, run workflow **iOS → App Store review** (or set `submit_to_app_store: true`).

### Optional email notify

Uncomment the `email:` block in `codemagic.yaml` and set your address under `recipients`.

## Android / Play Store

See [`PLAY_STORE.md`](PLAY_STORE.md). Android application ID: `com.azamanisub.vtu_app`.

## Code already done in this project

- Account deletion API + web + in-app Settings
- Privacy / Terms acceptance on registration
- Privacy / Terms / Support for store listings
- `Info.plist`: Face ID + Contacts, portrait, name `azamanisub`
- Bundle ID: `com.azamanisub.vtuApp` (iOS) / `com.azamanisub.vtu_app` (Android)
- Legal links + delete account in Settings

## App Privacy categories to declare

- Name, Email, Phone
- Purchase History / Financial Info (transactions, wallet)
- Other User Content (KYC BVN/NIN when submitted)
- Contacts (optional, user-initiated picker)
- Device ID / product interaction as needed for auth
- Biometrics: on-device only (not sent to server)
- Tracking / Advertising: **No**
