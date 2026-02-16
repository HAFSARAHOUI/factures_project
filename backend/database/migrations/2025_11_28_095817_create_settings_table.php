<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Vérifier si la table settings existe déjà
        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->string('company_name')->nullable();
                $table->string('company_email')->nullable();
                $table->string('company_phone')->nullable();
                $table->string('currency')->default('MAD');
                $table->decimal('tax_rate', 5, 2)->default(20.00);
                $table->string('invoice_prefix')->default('FAC');
                
                // Champs pour les informations de société
                $table->string('ice')->nullable();
                $table->string('rc')->nullable();
                $table->text('address')->nullable();
                $table->string('phone')->nullable();
                $table->string('iban')->nullable();
                $table->string('if_number')->nullable();
                $table->string('patente')->nullable();
                $table->string('cnss')->nullable();
                $table->string('tva_number')->nullable();
                $table->string('city')->nullable();
                $table->string('postal_code')->nullable();
                $table->string('fix')->nullable();
                
                // Pour le logo
                $table->string('logo_path')->nullable();
                $table->string('logo_url')->nullable();
                
                // Champs pour la personnalisation
                $table->string('date_format')->default('d/m/Y');
                $table->string('primary_color')->default('#3B82F6');
                $table->string('secondary_color')->default('#1E40AF');
                $table->string('font_family')->default('Arial');
                $table->text('footer_text')->nullable();
                $table->boolean('show_qr_code')->default(true);
                $table->boolean('watermark')->default(false);
                
                $table->timestamps();
                
                // Un seul settings par utilisateur
                $table->unique('user_id');
            });
        } else {
            // Ajouter les nouvelles colonnes si elles n'existent pas déjà
            Schema::table('settings', function (Blueprint $table) {
                // Champs pour les informations de société
                if (!Schema::hasColumn('settings', 'ice')) {
                    $table->string('ice')->nullable()->after('invoice_prefix');
                }
                
                if (!Schema::hasColumn('settings', 'rc')) {
                    $table->string('rc')->nullable()->after('ice');
                }
                
                if (!Schema::hasColumn('settings', 'address')) {
                    $table->text('address')->nullable()->after('rc');
                }
                
                if (!Schema::hasColumn('settings', 'phone')) {
                    $table->string('phone')->nullable()->after('address');
                }
                
                if (!Schema::hasColumn('settings', 'iban')) {
                    $table->string('iban')->nullable()->after('phone');
                }
                
                if (!Schema::hasColumn('settings', 'if_number')) {
                    $table->string('if_number')->nullable()->after('iban');
                }
                
                if (!Schema::hasColumn('settings', 'patente')) {
                    $table->string('patente')->nullable()->after('if_number');
                }
                
                if (!Schema::hasColumn('settings', 'cnss')) {
                    $table->string('cnss')->nullable()->after('patente');
                }
                
                if (!Schema::hasColumn('settings', 'tva_number')) {
                    $table->string('tva_number')->nullable()->after('cnss');
                }
                
                if (!Schema::hasColumn('settings', 'city')) {
                    $table->string('city')->nullable()->after('tva_number');
                }
                
                if (!Schema::hasColumn('settings', 'postal_code')) {
                    $table->string('postal_code')->nullable()->after('city');
                }
                
                if (!Schema::hasColumn('settings', 'fix')) {
                    $table->string('fix')->nullable()->after('postal_code');
                }
                
                // Pour le logo
                if (!Schema::hasColumn('settings', 'logo_path')) {
                    $table->string('logo_path')->nullable()->after('fix');
                }
                
                if (!Schema::hasColumn('settings', 'logo_url')) {
                    $table->string('logo_url')->nullable()->after('logo_path');
                }
                
                // Champs pour la personnalisation (existants)
                if (!Schema::hasColumn('settings', 'date_format')) {
                    $table->string('date_format')->default('d/m/Y')->after('logo_url');
                }
                
                if (!Schema::hasColumn('settings', 'primary_color')) {
                    $table->string('primary_color')->default('#3B82F6')->after('date_format');
                }
                
                if (!Schema::hasColumn('settings', 'secondary_color')) {
                    $table->string('secondary_color')->default('#1E40AF')->after('primary_color');
                }
                
                if (!Schema::hasColumn('settings', 'font_family')) {
                    $table->string('font_family')->default('Arial')->after('secondary_color');
                }
                
                if (!Schema::hasColumn('settings', 'footer_text')) {
                    $table->text('footer_text')->nullable()->after('font_family');
                }
                
                if (!Schema::hasColumn('settings', 'show_qr_code')) {
                    $table->boolean('show_qr_code')->default(true)->after('footer_text');
                }
                
                if (!Schema::hasColumn('settings', 'watermark')) {
                    $table->boolean('watermark')->default(false)->after('show_qr_code');
                }
            });
        }
    }

    public function down()
    {
        // Supprimer les nouvelles colonnes (rollback sécurisé)
        Schema::table('settings', function (Blueprint $table) {
            $columns = [
                'watermark',
                'show_qr_code',
                'footer_text',
                'font_family',
                'secondary_color',
                'primary_color',
                'date_format',
                'logo_url',
                'logo_path',
                'fix',
                'postal_code',
                'city',
                'tva_number',
                'cnss',
                'patente',
                'if_number',
                'iban',
                'phone',
                'address',
                'rc',
                'ice'
            ];
            
            foreach ($columns as $column) {
                if (Schema::hasColumn('settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        // Optionnel: Supprimer la table complète si c'est une nouvelle installation
        // Schema::dropIfExists('settings');
    }
};