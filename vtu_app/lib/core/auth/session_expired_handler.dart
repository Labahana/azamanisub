/// Notifies the app when JWT refresh fails and the user must sign in again.
class SessionExpiredHandler {
  static void Function()? _onSessionExpired;

  static void register(void Function()? callback) {
    _onSessionExpired = callback;
  }

  static void notify() {
    _onSessionExpired?.call();
  }
}
