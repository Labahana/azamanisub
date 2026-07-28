# Play Store release checklist — azamanisub

## Application ID

`com.azamanisub.vtu_app` (must match Play Console package name)

## 1. App icon (required before AAB upload)

Ensure a square logo exists at `assets/images/logo.jpg` (or `app_icon.png`), then:

```bash
cd azamanisub/vtu_app
dart run flutter_launcher_icons
```

Play Console also needs a **512×512** high-res icon for the store listing.

## 2. Upload signing (required for release builds)

1. Copy `android/key.properties.example` → `android/key.properties`
2. Create a keystore (once) and point `storeFile` at it
3. Release builds **fail** if `key.properties` is missing (no debug fallback)

```bash
flutter build appbundle --release
```

Upload the `.aab` from `build/app/outputs/bundle/release/`.

## 3. Play Console URLs

| Purpose | URL |
|---------|-----|
| Privacy policy | https://azamanisub.com.ng/privacy-policy.php |
| Account deletion | https://azamanisub.com.ng/delete-account.php |
| Support | https://azamanisub.com.ng/support.php |
| Terms | https://azamanisub.com.ng/terms-of-service.php |

## 4. Data Safety (Console form)

Declare: personal info (name, email, phone), financial/transactions, device IDs as needed for auth, optional contacts via picker, government ID (BVN/NIN) for KYC. Advertising ID: **No**. Account deletion: **Yes** (in-app Settings + web URL above).

## 5. Already implemented in the app

- In-app account deletion (Settings)
- Privacy / Terms acceptance on registration
- Legal links in Settings (Privacy, Terms, Support)
- HTTPS only (`usesCleartextTraffic=false`)
- Package / namespace: `com.azamanisub.vtu_app`
