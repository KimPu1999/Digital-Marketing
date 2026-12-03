import 'package:flutter/material.dart';

import 'core/config/app_config.dart';
import 'core/network/api_client.dart';
import 'core/security/session_store.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const MobileApp());
}

class MobileApp extends StatefulWidget {
  const MobileApp({super.key});

  @override
  State<MobileApp> createState() => _MobileAppState();
}

class _MobileAppState extends State<MobileApp> {
  final _config = AppConfig.fromEnvironment();
  final _store = const SessionStore();
  late final ApiClient _api = ApiClient(_config.apiBaseUrl);
  Map<String, dynamic>? _user;
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  Future<void> _restoreSession() async {
    final token = await _store.readToken();
    if (token != null) {
      _api.setToken(token);
      try {
        _user = (await _api.get('/mobile/v1/me'))['data'] as Map<String, dynamic>?;
      } on MobileApiException {
        await _store.clear();
        _api.clearToken();
      }
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _login(String email, String password) async {
    setState(() { _loading = true; _error = null; });
    try {
      final response = await _api.post('/mobile/v1/auth/login', data: {
        'email': email,
        'password': password,
        'area': 'customer',
        'device_name': 'Flutter mobile',
      });
      final token = response['token'] as String;
      await _store.saveToken(token);
      _api.setToken(token);
      _user = response['data'] as Map<String, dynamic>?;
    } on MobileApiException catch (error) {
      _error = error.message;
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _logout() async {
    try { await _api.post('/mobile/v1/auth/logout'); } catch (_) {}
    await _store.clear();
    _api.clearToken();
    if (mounted) setState(() => _user = null);
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      debugShowCheckedModeBanner: false,
      theme: ThemeData(colorSchemeSeed: const Color(0xFF059669), useMaterial3: true),
      home: _loading
          ? const Scaffold(body: Center(child: CircularProgressIndicator()))
          : _user == null
              ? LoginScreen(error: _error, onLogin: _login)
              : DashboardScreen(user: _user!, environment: _config.environment, onLogout: _logout),
    );
  }
}

class LoginScreen extends StatefulWidget {
  const LoginScreen({required this.onLogin, this.error, super.key});
  final Future<void> Function(String email, String password) onLogin;
  final String? error;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();

  @override
  Widget build(BuildContext context) => Scaffold(
        body: SafeArea(
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  const Text('Digital Marketing', style: TextStyle(fontSize: 28, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 8),
                  Text('Sign in to your workspace', style: Theme.of(context).textTheme.bodyMedium),
                  const SizedBox(height: 24),
                  TextField(controller: _email, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email', border: OutlineInputBorder())),
                  const SizedBox(height: 12),
                  TextField(controller: _password, obscureText: true, decoration: const InputDecoration(labelText: 'Password', border: OutlineInputBorder())),
                  if (widget.error != null) ...[const SizedBox(height: 12), Text(widget.error!, style: TextStyle(color: Colors.red))],
                  const SizedBox(height: 20),
                  FilledButton(onPressed: () => widget.onLogin(_email.text.trim(), _password.text), child: const Text('Sign in')),
                ]),
              ),
            ),
          ),
        ),
      );
}

class DashboardScreen extends StatelessWidget {
  const DashboardScreen({required this.user, required this.environment, required this.onLogout, super.key});
  final Map<String, dynamic> user;
  final String environment;
  final Future<void> Function() onLogout;

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('Workspace'), actions: [IconButton(onPressed: onLogout, icon: const Icon(Icons.logout), tooltip: 'Sign out')]),
        body: ListView(padding: const EdgeInsets.all(20), children: [
          Text('Welcome, ${user['name'] ?? 'there'}', style: Theme.of(context).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w800)),
          const SizedBox(height: 8),
          Text('Environment: $environment'),
          const SizedBox(height: 20),
          Card(child: ListTile(leading: const Icon(Icons.verified_user_outlined), title: const Text('Authenticated session'), subtitle: Text('${(user['roles'] as List<dynamic>?)?.join(', ') ?? 'Member'} · Server-authorized'))),
        ]),
      );
}
