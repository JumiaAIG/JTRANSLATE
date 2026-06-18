<?php

namespace Database\Seeders;

use App\Models\Keys;
use App\Models\KeyTranslations;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

class KeySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();
        $projects = Project::with('projectLanguages')->get();

        foreach ($projects as $project) {
            $this->seedProjectKeys($project, $user);
        }

        $this->command->info('Created sample keys and translations for all projects.');
    }

    private function seedProjectKeys(Project $project, ?User $user): void
    {
        $keys = $this->getKeysForProject($project->name);
        $languages = $project->projectLanguages;
        $sourceLanguage = $project->sourceLanguage;

        foreach ($keys as $keyData) {
            $key = Keys::create([
                'project_id' => $project->id,
                'key' => $keyData['key'],
                'instructions' => $keyData['instructions'] ?? null,
                'status' => $keyData['status'] ?? 'active',
                'created_by_id' => $user?->id,
            ]);

            // Create source translation
            if ($sourceLanguage) {
                KeyTranslations::create([
                    'key_id' => $key->id,
                    'project_language_id' => $sourceLanguage->id,
                    'translation' => $keyData['source'],
                    'status' => 'published',
                    'is_machine_translated' => false,
                    'last_modified_by_id' => $user?->id,
                ]);
            }

            // Create translations for other languages
            foreach ($languages as $language) {
                if ($sourceLanguage && $language->id === $sourceLanguage->id) {
                    continue;
                }

                $translations = $keyData['translations'] ?? [];
                $localeCode = $language->locale->locale;

                if (isset($translations[$localeCode])) {
                    KeyTranslations::create([
                        'key_id' => $key->id,
                        'project_language_id' => $language->id,
                        'translation' => $translations[$localeCode]['text'],
                        'status' => $translations[$localeCode]['status'] ?? 'draft',
                        'is_machine_translated' => $translations[$localeCode]['machine'] ?? false,
                        'last_modified_by_id' => $user?->id,
                    ]);
                }
            }
        }
    }

    private function getKeysForProject(string $projectName): array
    {
        return match ($projectName) {
            'E-commerce Platform' => $this->getEcommerceKeys(),
            'Mobile App' => $this->getMobileAppKeys(),
            'Marketing Website' => $this->getWebsiteKeys(),
            default => [],
        };
    }

    private function getEcommerceKeys(): array
    {
        return [
            [
                'key' => 'common.add_to_cart',
                'source' => 'Add to Cart',
                'instructions' => 'Button text for adding items to shopping cart. Keep it short.',
                'translations' => [
                    'fr' => ['text' => 'Ajouter au panier', 'status' => 'published'],
                    'es' => ['text' => 'Agregar al carrito', 'status' => 'published'],
                    'de' => ['text' => 'In den Warenkorb', 'status' => 'reviewed'],
                ],
            ],
            [
                'key' => 'common.checkout',
                'source' => 'Checkout',
                'translations' => [
                    'fr' => ['text' => 'Paiement', 'status' => 'published'],
                    'es' => ['text' => 'Finalizar compra', 'status' => 'published'],
                    'de' => ['text' => 'Zur Kasse', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'common.search_placeholder',
                'source' => 'Search products...',
                'translations' => [
                    'fr' => ['text' => 'Rechercher des produits...', 'status' => 'translated'],
                    'es' => ['text' => 'Buscar productos...', 'status' => 'translated'],
                    'de' => ['text' => 'Produkte suchen...', 'status' => 'draft', 'machine' => true],
                ],
            ],
            [
                'key' => 'cart.empty_message',
                'source' => 'Your cart is empty',
                'translations' => [
                    'fr' => ['text' => 'Votre panier est vide', 'status' => 'published'],
                    'es' => ['text' => 'Tu carrito está vacío', 'status' => 'published'],
                    'de' => ['text' => 'Ihr Warenkorb ist leer', 'status' => 'translated'],
                ],
            ],
            [
                'key' => 'cart.item_count',
                'source' => '{count} item(s) in your cart',
                'instructions' => 'Placeholder {count} will be replaced with the number of items.',
                'translations' => [
                    'fr' => ['text' => '{count} article(s) dans votre panier', 'status' => 'published'],
                    'es' => ['text' => '{count} artículo(s) en tu carrito', 'status' => 'reviewed'],
                    'de' => ['text' => '{count} Artikel in Ihrem Warenkorb', 'status' => 'draft'],
                ],
            ],
            [
                'key' => 'checkout.shipping_address',
                'source' => 'Shipping Address',
                'translations' => [
                    'fr' => ['text' => 'Adresse de livraison', 'status' => 'published'],
                    'es' => ['text' => 'Dirección de envío', 'status' => 'published'],
                    'de' => ['text' => 'Lieferadresse', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'checkout.payment_method',
                'source' => 'Payment Method',
                'translations' => [
                    'fr' => ['text' => 'Mode de paiement', 'status' => 'published'],
                    'es' => ['text' => 'Método de pago', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'checkout.order_summary',
                'source' => 'Order Summary',
                'translations' => [
                    'fr' => ['text' => 'Récapitulatif de la commande', 'status' => 'translated'],
                    'es' => ['text' => 'Resumen del pedido', 'status' => 'translated'],
                    'de' => ['text' => 'Bestellübersicht', 'status' => 'draft', 'machine' => true],
                ],
            ],
            [
                'key' => 'product.out_of_stock',
                'source' => 'Out of Stock',
                'translations' => [
                    'fr' => ['text' => 'Rupture de stock', 'status' => 'published'],
                    'es' => ['text' => 'Agotado', 'status' => 'published'],
                    'de' => ['text' => 'Nicht auf Lager', 'status' => 'reviewed'],
                ],
            ],
            [
                'key' => 'product.add_to_wishlist',
                'source' => 'Add to Wishlist',
                'translations' => [
                    'fr' => ['text' => 'Ajouter à la liste de souhaits', 'status' => 'translated'],
                    'es' => ['text' => 'Agregar a favoritos', 'status' => 'draft'],
                ],
            ],
            [
                'key' => 'errors.payment_failed',
                'source' => 'Payment failed. Please try again.',
                'status' => 'active',
                'translations' => [
                    'fr' => ['text' => 'Le paiement a échoué. Veuillez réessayer.', 'status' => 'published'],
                    'es' => ['text' => 'El pago ha fallado. Por favor, inténtelo de nuevo.', 'status' => 'reviewed'],
                ],
            ],
            [
                'key' => 'notifications.order_confirmed',
                'source' => 'Your order #{orderId} has been confirmed!',
                'instructions' => 'Email notification. {orderId} is the order number.',
                'translations' => [
                    'fr' => ['text' => 'Votre commande #{orderId} a été confirmée !', 'status' => 'published'],
                    'es' => ['text' => '¡Tu pedido #{orderId} ha sido confirmado!', 'status' => 'published'],
                    'de' => ['text' => 'Ihre Bestellung #{orderId} wurde bestätigt!', 'status' => 'translated'],
                ],
            ],
        ];
    }

    private function getMobileAppKeys(): array
    {
        return [
            [
                'key' => 'onboarding.welcome',
                'source' => 'Welcome to the App',
                'translations' => [
                    'ja' => ['text' => 'アプリへようこそ', 'status' => 'published'],
                    'zh' => ['text' => '欢迎使用本应用', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'onboarding.skip',
                'source' => 'Skip',
                'translations' => [
                    'ja' => ['text' => 'スキップ', 'status' => 'published'],
                    'zh' => ['text' => '跳过', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'onboarding.next',
                'source' => 'Next',
                'translations' => [
                    'ja' => ['text' => '次へ', 'status' => 'published'],
                    'zh' => ['text' => '下一步', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'settings.notifications',
                'source' => 'Notifications',
                'translations' => [
                    'ja' => ['text' => '通知', 'status' => 'published'],
                    'zh' => ['text' => '通知', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'settings.language',
                'source' => 'Language',
                'translations' => [
                    'ja' => ['text' => '言語', 'status' => 'published'],
                    'zh' => ['text' => '语言', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'settings.dark_mode',
                'source' => 'Dark Mode',
                'translations' => [
                    'ja' => ['text' => 'ダークモード', 'status' => 'translated'],
                    'zh' => ['text' => '深色模式', 'status' => 'translated'],
                ],
            ],
            [
                'key' => 'errors.network',
                'source' => 'Network error. Check your connection.',
                'translations' => [
                    'ja' => ['text' => 'ネットワークエラー。接続を確認してください。', 'status' => 'reviewed'],
                    'zh' => ['text' => '网络错误。请检查您的连接。', 'status' => 'reviewed'],
                ],
            ],
            [
                'key' => 'push.new_message',
                'source' => 'You have a new message from {sender}',
                'instructions' => 'Push notification. {sender} is the sender name.',
                'translations' => [
                    'ja' => ['text' => '{sender}から新しいメッセージがあります', 'status' => 'published'],
                    'zh' => ['text' => '您有来自{sender}的新消息', 'status' => 'published'],
                ],
            ],
        ];
    }

    private function getWebsiteKeys(): array
    {
        return [
            [
                'key' => 'hero.title',
                'source' => 'Build Something Amazing',
                'translations' => [
                    'fr' => ['text' => 'Construisez quelque chose d\'incroyable', 'status' => 'published'],
                    'pt' => ['text' => 'Construa algo incrível', 'status' => 'published'],
                    'ar' => ['text' => 'ابنِ شيئاً مذهلاً', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'hero.subtitle',
                'source' => 'The platform that helps you create, manage, and scale your business.',
                'translations' => [
                    'fr' => ['text' => 'La plateforme qui vous aide à créer, gérer et développer votre entreprise.', 'status' => 'published'],
                    'pt' => ['text' => 'A plataforma que ajuda você a criar, gerenciar e escalar seu negócio.', 'status' => 'translated'],
                    'ar' => ['text' => 'المنصة التي تساعدك على إنشاء وإدارة وتوسيع أعمالك.', 'status' => 'reviewed'],
                ],
            ],
            [
                'key' => 'cta.get_started',
                'source' => 'Get Started Free',
                'translations' => [
                    'fr' => ['text' => 'Commencer gratuitement', 'status' => 'published'],
                    'pt' => ['text' => 'Comece grátis', 'status' => 'published'],
                    'ar' => ['text' => 'ابدأ مجاناً', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'cta.learn_more',
                'source' => 'Learn More',
                'translations' => [
                    'fr' => ['text' => 'En savoir plus', 'status' => 'published'],
                    'pt' => ['text' => 'Saiba mais', 'status' => 'published'],
                    'ar' => ['text' => 'اعرف المزيد', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'nav.pricing',
                'source' => 'Pricing',
                'translations' => [
                    'fr' => ['text' => 'Tarifs', 'status' => 'published'],
                    'pt' => ['text' => 'Preços', 'status' => 'published'],
                    'ar' => ['text' => 'الأسعار', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'nav.about',
                'source' => 'About Us',
                'translations' => [
                    'fr' => ['text' => 'À propos', 'status' => 'published'],
                    'pt' => ['text' => 'Sobre nós', 'status' => 'published'],
                    'ar' => ['text' => 'من نحن', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'footer.copyright',
                'source' => '© {year} Company Name. All rights reserved.',
                'instructions' => '{year} will be replaced with current year.',
                'translations' => [
                    'fr' => ['text' => '© {year} Nom de l\'entreprise. Tous droits réservés.', 'status' => 'published'],
                    'pt' => ['text' => '© {year} Nome da Empresa. Todos os direitos reservados.', 'status' => 'translated'],
                    'ar' => ['text' => '© {year} اسم الشركة. جميع الحقوق محفوظة.', 'status' => 'draft'],
                ],
            ],
            [
                'key' => 'footer.privacy_policy',
                'source' => 'Privacy Policy',
                'translations' => [
                    'fr' => ['text' => 'Politique de confidentialité', 'status' => 'published'],
                    'pt' => ['text' => 'Política de privacidade', 'status' => 'published'],
                    'ar' => ['text' => 'سياسة الخصوصية', 'status' => 'published'],
                ],
            ],
            [
                'key' => 'footer.terms',
                'source' => 'Terms of Service',
                'translations' => [
                    'fr' => ['text' => 'Conditions d\'utilisation', 'status' => 'published'],
                    'pt' => ['text' => 'Termos de serviço', 'status' => 'translated'],
                    'ar' => ['text' => 'شروط الخدمة', 'status' => 'translated'],
                ],
            ],
            [
                'key' => 'contact.email_label',
                'source' => 'Email Address',
                'translations' => [
                    'fr' => ['text' => 'Adresse e-mail', 'status' => 'published'],
                    'pt' => ['text' => 'Endereço de e-mail', 'status' => 'published'],
                    'ar' => ['text' => 'عنوان البريد الإلكتروني', 'status' => 'published'],
                ],
            ],
        ];
    }
}
