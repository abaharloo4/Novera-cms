<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('builder_documents', function (Blueprint $table): void {
            $table->index(['slug', 'locale', 'status'], 'builder_doc_slug_locale_status_idx');
        });

        Schema::table('builder_revisions', function (Blueprint $table): void {
            $table->index(['document_id', 'is_autosave', 'id'], 'builder_rev_autosave_idx');
        });

        Schema::table('entry_terms', function (Blueprint $table): void {
            $table->index('term_id', 'entry_terms_term_id_idx');
        });

        Schema::table('entries', function (Blueprint $table): void {
            $table->index(['post_type_id', 'status', 'published_at'], 'entries_type_status_pub_idx');
        });

        Schema::table('menus', function (Blueprint $table): void {
            $table->index(['location', 'locale'], 'menus_location_locale_idx');
        });

        Schema::table('menu_items', function (Blueprint $table): void {
            $table->index(['menu_id', 'sort_order'], 'menu_items_menu_sort_idx');
        });

        Schema::table('outbox_messages', function (Blueprint $table): void {
            $table->index(['status', 'available_at'], 'outbox_status_available_idx');
        });

        Schema::table('comments', function (Blueprint $table): void {
            $table->index(['commentable_type', 'commentable_id', 'status'], 'comments_morph_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table): void {
            $table->dropIndex('comments_morph_status_idx');
        });
        Schema::table('outbox_messages', function (Blueprint $table): void {
            $table->dropIndex('outbox_status_available_idx');
        });
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropIndex('menu_items_menu_sort_idx');
        });
        Schema::table('menus', function (Blueprint $table): void {
            $table->dropIndex('menus_location_locale_idx');
        });
        Schema::table('entries', function (Blueprint $table): void {
            $table->dropIndex('entries_type_status_pub_idx');
        });
        Schema::table('entry_terms', function (Blueprint $table): void {
            $table->dropIndex('entry_terms_term_id_idx');
        });
        Schema::table('builder_revisions', function (Blueprint $table): void {
            $table->dropIndex('builder_rev_autosave_idx');
        });
        Schema::table('builder_documents', function (Blueprint $table): void {
            $table->dropIndex('builder_doc_slug_locale_status_idx');
        });
    }
};
