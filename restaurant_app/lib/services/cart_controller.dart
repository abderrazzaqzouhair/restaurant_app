import 'package:flutter/foundation.dart';

class CartItem {
  CartItem({required this.id, required this.name, required this.price, this.imageUrl, this.quantity = 1});
  final int id;
  final String name;
  final double price;
  final String? imageUrl;
  int quantity;
}

class CartController extends ChangeNotifier {
  CartController._internal();
  static final CartController instance = CartController._internal();

  final List<CartItem> _items = <CartItem>[];

  List<CartItem> get items => List.unmodifiable(_items);

  double get total => _items.fold(0.0, (sum, item) => sum + (item.price * item.quantity));

  void addItem({required int id, required String name, required double price, String? imageUrl}) {
    final existing = _items.where((e) => e.id == id).toList();
    if (existing.isNotEmpty) {
      existing.first.quantity += 1;
    } else {
      _items.add(CartItem(id: id, name: name, price: price, imageUrl: imageUrl));
    }
    notifyListeners();
  }

  void removeItem(int id) {
    _items.removeWhere((e) => e.id == id);
    notifyListeners();
  }

  void clear() {
    _items.clear();
    notifyListeners();
  }

  void increment(int id) {
    final item = _items.where((e) => e.id == id).cast<CartItem?>().firstWhere((e) => e != null, orElse: () => null);
    if (item != null) {
      item.quantity += 1;
      notifyListeners();
    }
  }

  void decrement(int id) {
    final item = _items.where((e) => e.id == id).cast<CartItem?>().firstWhere((e) => e != null, orElse: () => null);
    if (item != null) {
      if (item.quantity > 1) {
        item.quantity -= 1;
      } else {
        _items.removeWhere((e) => e.id == id);
      }
      notifyListeners();
    }
  }
}


