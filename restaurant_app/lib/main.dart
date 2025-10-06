import 'package:flutter/material.dart';
import 'package:restaurant_app/screens/auth/login_screen.dart';
import 'package:restaurant_app/screens/auth/register_screen.dart';
import 'package:restaurant_app/screens/auth/verify_email_screen.dart';
import 'package:restaurant_app/services/api_client.dart';
import 'package:restaurant_app/screens/home/home_screen.dart';
import 'package:restaurant_app/screens/splash_screen.dart';

void main() {
  runApp(const MyApp());
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  static final ApiClient _api = ApiClient();

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Restaurant App',
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(seedColor: Colors.deepPurple),
        useMaterial3: true,
      ),
      initialRoute: '/splash',
      routes: {
        '/splash': (_) => SplashScreen(api: _api),
        '/login': (_) => LoginScreen(api: _api),
        '/register': (_) => RegisterScreen(api: _api),
        '/verify': (context) {
          final emailArg = ModalRoute.of(context)?.settings.arguments;
          final email = (emailArg is String) ? emailArg : '';
          return VerifyEmailScreen(api: _api, email: email);
        },
        '/home': (_) => HomeScreen(api: _api),
      },
    );
  }
}

