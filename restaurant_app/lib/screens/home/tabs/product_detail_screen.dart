import 'package:flutter/material.dart';
import 'package:restaurant_app/services/cart_controller.dart';

class ProductDetailScreen extends StatefulWidget {
  const ProductDetailScreen({
    super.key,
    required this.product,
    required this.id,
    required this.name,
    required this.description,
    required this.price,
    required this.imageUrl,
  });

  final Map<String, dynamic> product;
  final int id;
  final String name;
  final String description;
  final double price;
  final String imageUrl;

  @override
  State<ProductDetailScreen> createState() => _ProductDetailScreenState();
}

class _ProductDetailScreenState extends State<ProductDetailScreen> {
  void _onCartChanged() {
    if (mounted) setState(() {});
  }

  @override
  void initState() {
    super.initState();
    CartController.instance.addListener(_onCartChanged);
  }

  @override
  void dispose() {
    CartController.instance.removeListener(_onCartChanged);
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final inCart = CartController.instance.items.any((e) => e.id == widget.id);
    return Scaffold(
      appBar: AppBar(title: Text(widget.name)),
      body: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (widget.imageUrl.isNotEmpty)
              AspectRatio(
                aspectRatio: 16 / 9,
                child: Image.network(
                  widget.imageUrl,
                  fit: BoxFit.cover,
                  errorBuilder: (_, __, ___) => const Center(child: Icon(Icons.broken_image, size: 48)),
                ),
              )
            else
              const SizedBox(height: 200, child: Center(child: Icon(Icons.fastfood, size: 48))),
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(widget.name, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700)),
                  const SizedBox(height: 8),
                  Text('MAD ${widget.price.toStringAsFixed(2)}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
                  const SizedBox(height: 12),
                  Text(widget.description.isEmpty ? 'No description' : widget.description),
                ],
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: SizedBox(
            height: 48,
            child: ElevatedButton.icon(
              onPressed: inCart
                  ? null
                  : () {
                      CartController.instance.addItem(
                        id: widget.id,
                        name: widget.name,
                        price: widget.price,
                        imageUrl: widget.imageUrl.isEmpty ? null : widget.imageUrl,
                      );
                      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Added ${widget.name} to cart')));
                    },
              icon: Icon(inCart ? Icons.check_circle : Icons.add_shopping_cart),
              label: Text(inCart ? 'Added' : 'Add to cart'),
            ),
          ),
        ),
      ),
    );
  }
}


