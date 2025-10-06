import 'dart:convert';

import 'package:http/http.dart' as http;

class ApiClient {
  ApiClient({http.Client? httpClient, String? baseUrl})
      : _http = httpClient ?? http.Client(),
        _baseUrl = _normalizeBaseUrl(baseUrl ?? 'https://zouhairdev.com/public/api');

  final http.Client _http;
  final String _baseUrl;

  String? _jwtToken;

  String? get token => _jwtToken;

  void setToken(String? token) {
    _jwtToken = token;
  }

  Map<String, String> _headers({bool auth = false}) {
    final headers = <String, String>{
      'Content-Type': 'application/json',
      'Accept': 'application/json',
    };
    // Include Authorization whenever a token exists, even for public endpoints,
    // to support servers that require auth for reads.
    if (_jwtToken != null && _jwtToken!.isNotEmpty) {
      headers['Authorization'] = 'Bearer $_jwtToken';
    }
    return headers;
  }

  Uri _uri(String path) {
    final normalizedPath = path.startsWith('/') ? path : '/$path';
    return Uri.parse('$_baseUrl$normalizedPath');
  }

  static String _normalizeBaseUrl(String url) {
    // remove trailing slashes
    return url.replaceAll(RegExp(r"/+$"), '');
  }

  // Resolve relative asset/media paths to absolute URLs
  String resolveUrl(String pathOrUrl) {
    final value = pathOrUrl.trim();
    if (value.isEmpty) return '';
    if (value.startsWith('http://') || value.startsWith('https://')) return value;
    // derive origin like https://host/.../public from base https://host/.../public/api
    final origin = _baseUrl.replaceFirst(RegExp(r"/api$"), '');
    final cleaned = value.startsWith('/') ? value.substring(1) : value;
    return "$origin/$cleaned";
  }

  Future<Map<String, dynamic>> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) async {
    final response = await _http.post(
      _uri('/register'),
      headers: _headers(),
      body: jsonEncode({
        'name': name,
        'email': email,
        'password': password,
        'password_confirmation': passwordConfirmation,
      }),
    );
    return _decode(response);
  }

  Future<String?> verifyEmailCode({
    required String email,
    required String code,
  }) async {
    final response = await _http.post(
      _uri('/verify-email-code'),
      headers: _headers(),
      body: jsonEncode({
        'email': email,
        'code': code,
      }),
    );
    final data = _decode(response);
    final token = data['token'] as String?;
    if (token != null) {
      setToken(token);
    }
    return token;
  }

  Future<String> login({
    required String email,
    required String password,
  }) async {
    final response = await _http.post(
      _uri('/login'),
      headers: _headers(),
      body: jsonEncode({
        'email': email,
        'password': password,
      }),
    );
    final data = _decode(response);
    final token = data['token'] as String?;
    if (token == null || token.isEmpty) {
      throw Exception('Token missing in response');
    }
    setToken(token);
    return token;
  }

  Future<String?> refreshToken({required String token}) async {
    final response = await _http.post(
      _uri('/refresh'),
      headers: _headers(),
      body: jsonEncode({'token': token}),
    );
    final data = _decode(response);
    final newToken = (data['token'] ?? data['access_token']) as String?;
    if (newToken != null) {
      setToken(newToken);
    }
    return newToken;
  }

  Future<Map<String, dynamic>> resendEmailCode({required String email}) async {
    final response = await _http.post(
      _uri('/resend-email-code'),
      headers: _headers(),
      body: jsonEncode({'email': email}),
    );
    return _decode(response);
  }

  // Products
  Future<List<dynamic>> getProducts({String? search, String? category, num? minPrice, num? maxPrice}) async {
    final params = <String, String>{};
    if (search != null && search.isNotEmpty) params['search'] = search;
    if (category != null && category.isNotEmpty) params['category'] = category;
    if (minPrice != null) params['min_price'] = minPrice.toString();
    if (maxPrice != null) params['max_price'] = maxPrice.toString();
    final uri = _uri('/products').replace(queryParameters: params.isEmpty ? null : params);
    final response = await _http.get(uri, headers: _headers());
    final data = _decode(response);
    final list = (data['data'] is List)
        ? List<dynamic>.from(data['data'] as List)
        : <dynamic>[];
    return list;
  }

  // Orders (requires auth)
  Future<List<dynamic>> getOrders() async {
    final response = await _http.get(_uri('/orders'), headers: _headers(auth: true));
    final data = _decode(response);
    final list = (data['data'] is List)
        ? List<dynamic>.from(data['data'] as List)
        : <dynamic>[];
    return list;
  }
  Future<Map<String, dynamic>> getOrderDetails(int id) async {
    final response = await _http.get(_uri('/orders/$id'), headers: _headers(auth: true));
    if (response.statusCode == 200) {
      return jsonDecode(response.body) as Map<String, dynamic>;
    } else {
      throw Exception('Failed to load order details');
    }
  }

  // Profile (requires auth)
  Future<Map<String, dynamic>> getProfile() async {
    final response = await _http.get(_uri('/profile'), headers: _headers(auth: true));
    return _decode(response);
  }

  Future<Map<String, dynamic>> updateProfile({String? name, String? phone, String? address, String? avatar}) async {
    final body = <String, dynamic>{};
    if (name != null) body['name'] = name;
    if (phone != null) body['phone'] = phone;
    if (address != null) body['address'] = address;
    if (avatar != null) body['avatar'] = avatar;
    final response = await _http.patch(
      _uri('/profile'),
      headers: _headers(auth: true),
      body: jsonEncode(body),
    );
    return _decode(response);
  }

  // Create order
  Future<Map<String, dynamic>> createOrder({required List<Map<String, dynamic>> items}) async {
    final response = await _http.post(
      _uri('/orders'),
      headers: _headers(auth: true),
      body: jsonEncode({'items': items}),
    );
    return _decode(response);
  }

  Map<String, dynamic> _decode(http.Response response) {
    final status = response.statusCode;
    final text = response.body.isEmpty ? '{}' : response.body;
    final decoded = jsonDecode(text) as Object?;
    if (status >= 200 && status < 300) {
      return (decoded is Map<String, dynamic>) ? decoded : <String, dynamic>{'data': decoded};
    }
    if (decoded is Map<String, dynamic>) {
      final message = decoded['message'] ?? 'Request failed with status $status';
      throw ApiException(statusCode: status, message: message.toString(), body: decoded);
    }
    throw ApiException(statusCode: status, message: 'Request failed with status $status', body: {'raw': text});
  }
}

class ApiException implements Exception {
  ApiException({required this.statusCode, required this.message, required this.body});
  final int statusCode;
  final String message;
  final Map<String, dynamic> body;

  @override
  String toString() => 'ApiException($statusCode): $message';
}


