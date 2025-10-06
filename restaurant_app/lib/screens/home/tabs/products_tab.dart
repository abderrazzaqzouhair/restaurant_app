import 'package:flutter/material.dart';
import 'package:restaurant_app/services/api_client.dart';
import 'package:restaurant_app/services/cart_controller.dart';
import 'package:restaurant_app/screens/home/tabs/product_detail_screen.dart';

class ProductsTab extends StatefulWidget {
  const ProductsTab({super.key, required this.api});
  final ApiClient api;

  @override
  State<ProductsTab> createState() => _ProductsTabState();
}

class _ProductsTabState extends State<ProductsTab> {
  final TextEditingController _search = TextEditingController();
  Future<List<dynamic>>? _future;
  final PageController _bannerCtrl = PageController(viewportFraction: 0.9);
  int _bannerIndex = 0;
  void _onCartChanged() {
    if (mounted) setState(() {});
  }

  @override
  void initState() {
    super.initState();
    _load();
    CartController.instance.addListener(_onCartChanged);
  }

  void _load() {
    setState(() {
      _future = widget.api.getProducts(search: _search.text.trim());
    });
  }

  @override
  void dispose() {
    _search.dispose();
    _bannerCtrl.dispose();
    CartController.instance.removeListener(_onCartChanged);
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final bannerImages = const [
      'https://img.freepik.com/free-psd/food-menu-restaurant-facebook-cover-template_106176-384.jpg',
      'https://img.freepik.com/free-psd/delicious-burger-food-menu-facebook-cover-template_106176-379.jpg?t=st=1759685166~exp=1759688766~hmac=5d4aedbef157c84b1a97441b3062747cd1110d31fc4b1baa2f7e947651d03948&w=1060',
      'https://img.freepik.com/free-psd/delicious-burger-food-menu-facebook-cover-template_106176-722.jpg',
    ];

    return Column(
      children: [
        Padding(
  padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
  child: Row(
    children: [
      Expanded(
        child: Text(
          'Discover',
          style: Theme.of(context).textTheme.titleLarge?.copyWith(
                fontWeight: FontWeight.bold,
                color: const Color(0xFF333333),
                fontSize: 22,
              ),
        ),
      ),
      Container(
        decoration: BoxDecoration(
          border: Border.all(color: const Color(0xFFFF7622), width: 2),
          shape: BoxShape.circle,
        ),
        child: const CircleAvatar(
          radius: 20,
          backgroundImage: AssetImage('assets/profile_placeholder.png'),
          backgroundColor: Colors.white,
        ),
      ),
    ],
  ),
),
const SizedBox(height: 10),

// --- Banner Section ---
SizedBox(
  height: 180,
  child: PageView.builder(
    controller: _bannerCtrl,
    onPageChanged: (i) => setState(() => _bannerIndex = i),
    itemCount: bannerImages.length,
    itemBuilder: (_, i) => Padding(
      padding: const EdgeInsets.symmetric(horizontal: 8),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(18),
        child: Stack(
          fit: StackFit.expand,
          children: [
            Image.network(
              bannerImages[i],
              fit: BoxFit.cover,
              errorBuilder: (_, __, ___) => Container(
                color: Colors.grey.shade300,
                child: const Center(child: Icon(Icons.broken_image)),
              ),
            ),
            // Gradient overlay for better text contrast
            Container(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [Colors.black.withOpacity(0.3), Colors.transparent],
                  begin: Alignment.bottomCenter,
                  end: Alignment.topCenter,
                ),
              ),
            ),
          ],
        ),
      ),
    ),
  ),
),

// --- Indicator Dots ---
const SizedBox(height: 12),
Row(
  mainAxisAlignment: MainAxisAlignment.center,
  children: List.generate(
    bannerImages.length,
    (i) => AnimatedContainer(
      duration: const Duration(milliseconds: 300),
      margin: const EdgeInsets.symmetric(horizontal: 4),
      height: 6,
      width: _bannerIndex == i ? 22 : 8,
      decoration: BoxDecoration(
        color: _bannerIndex == i
            ? const Color(0xFFFF7622)
            : const Color(0xFFFF7622).withOpacity(0.3),
        borderRadius: BorderRadius.circular(6),
      ),
    ),
  ),
),

        Padding(
  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
  child: TextField(
    controller: _search,
    decoration: InputDecoration(
      hintText: 'Search for pizza, burger...',
      hintStyle: const TextStyle(color: Colors.grey, fontSize: 15),
      prefixIcon: const Icon(Icons.search, color: Color(0xFFFF7622)),
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: Colors.grey.shade300, width: 1.2),
      ),
      focusedBorder: const OutlineInputBorder(
        borderRadius: BorderRadius.all(Radius.circular(12)),
        borderSide: BorderSide(color: Color(0xFFFF7622), width: 2),
      ),
      suffixIcon: IconButton(
        icon: const Icon(Icons.close, color: Colors.grey),
        onPressed: () {
          _search.clear();
          _load();
        },
      ),
    ),
    cursorColor: const Color(0xFFFF7622),
    onSubmitted: (_) => _load(),
  ),
),

        Expanded(
          child: FutureBuilder<List<dynamic>>(
            future: _future,
            builder: (context, snapshot) {
              if (snapshot.connectionState == ConnectionState.waiting) {
                return const Center(child: CircularProgressIndicator());
              }
              if (snapshot.hasError) {
                return Center(child: Text('Error: ${snapshot.error}'));
              }
              final items = snapshot.data ?? const [];
              if (items.isEmpty) {
                return const Center(child: Text('No products'));
              }
              return ListView.builder(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                itemCount: items.length,
                itemBuilder: (_, i) {
                  final p = items[i] as Map<String, dynamic>;
                  final id = (p['id'] ?? 0) as int;
                  final name = (p['name'] ?? '').toString();
                  final desc = (p['description'] ?? '').toString();
                  final priceNum = (p['price'] is num) ? (p['price'] as num).toDouble() : double.tryParse('${p['price']}') ?? 0.0;
                  final rawImage = (p['image'] ?? p['image_url'] ?? '').toString();
                  final imageUrl = widget.api.resolveUrl(rawImage);
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: InkWell(
                      onTap: () {
                        Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => ProductDetailScreen(
                              product: p,
                              id: id,
                              name: name,
                              description: desc,
                              price: priceNum,
                              imageUrl: imageUrl,
                            ),
                          ),
                        );
                      },
                      child: Card(
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                        child: Row(
                          children: [
                            ClipRRect(
                              borderRadius: const BorderRadius.only(topLeft: Radius.circular(16), bottomLeft: Radius.circular(16)),
                              child: imageUrl.isEmpty
                                  ? Container(width: 100, height: 100, color: Colors.grey.shade200, child: const Icon(Icons.fastfood))
                                  : Image.network(
                                      imageUrl,
                                      width: 100,
                                      height: 100,
                                      fit: BoxFit.cover,
                                      errorBuilder: (_, __, ___) => Container(width: 100, height: 100, color: Colors.grey.shade200, child: const Icon(Icons.broken_image)),
                                    ),
                            ),
                            Expanded(
                              child: Padding(
                                padding: const EdgeInsets.all(12),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(name, style: const TextStyle(fontWeight: FontWeight.w600)),
                                    const SizedBox(height: 4),
                                    Text(desc, maxLines: 2, overflow: TextOverflow.ellipsis),
                                    const SizedBox(height: 8),
                                    Row(
                                      children: [
                                        Text('MAD ${priceNum.toStringAsFixed(2)}', style: const TextStyle(fontWeight: FontWeight.w700)),
                                        const Spacer(),
                                        Builder(
                                          builder: (context) {
                                            final inCart = CartController.instance.items.any((e) => e.id == id);
                                            return IconButton(
                                              icon: Icon(
                                                inCart ? Icons.check_circle : Icons.add_shopping_cart,
                                                color: inCart ? Colors.green : null,
                                              ),
                                              onPressed: inCart
                                                  ? null
                                                  : () {
                                                      CartController.instance.addItem(
                                                        id: id,
                                                        name: name,
                                                        price: priceNum,
                                                        imageUrl: imageUrl.isEmpty ? null : imageUrl,
                                                      );
                                                      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Added $name to cart')));
                                                    },
                                            );
                                          },
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  );
                },
              );
            },
          ),
        ),
      ],
    );
  }
}