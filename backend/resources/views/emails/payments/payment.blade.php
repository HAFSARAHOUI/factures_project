@extends('layouts.app')

@section('title', 'Détails du Paiement')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 p-4 sm:p-8">
    <!-- Email Modal (Backend Version) -->
    <div id="emailModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-3xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-gradient-to-r from-blue-600 to-indigo-600 text-white p-6 rounded-t-3xl flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <i data-lucide="mail" class="w-7 h-7"></i>
                    <div>
                        <h3 class="text-2xl font-black">Envoyer par Email</h3>
                        <p class="text-sm opacity-90">Envoyez le reçu de paiement au client</p>
                    </div>
                </div>
                <button onclick="closeEmailModal()" class="p-2 hover:bg-white/20 rounded-xl transition-all">
                    <i data-lucide="x" class="w-6 h-6"></i>
                </button>
            </div>

            <form id="emailForm" action="{{ route('payment.send-receipt') }}" method="POST">
                @csrf
                <input type="hidden" name="payment_id" value="{{ $payment->id }}">
                
                <div class="p-6 space-y-5">
                    <!-- To Email -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">
                            Destinataire <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="email"
                            name="to"
                            id="toEmail"
                            value="{{ $clientEmail ?? '' }}"
                            placeholder="client@example.com"
                            class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all"
                            required
                        >
                    </div>

                    <!-- CC & BCC -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">
                                CC
                            </label>
                            <input
                                type="text"
                                name="cc"
                                id="ccEmail"
                                placeholder="copie@example.com"
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all"
                            >
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">
                                BCC
                            </label>
                            <input
                                type="text"
                                name="bcc"
                                id="bccEmail"
                                placeholder="copie_cachee@example.com"
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all"
                            >
                        </div>
                    </div>

                    <!-- Subject -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">
                            Objet <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="subject"
                            id="emailSubject"
                            value="Reçu de paiement - Facture {{ $payment->invoice_number }}"
                            placeholder="Objet de l'email"
                            class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all"
                            required
                        >
                    </div>

                    <!-- Message -->
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">
                            Message <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            name="message"
                            id="emailMessage"
                            placeholder="Votre message..."
                            rows="12"
                            class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all font-mono text-sm"
                            required
                        >Bonjour,

Nous vous confirmons la réception de votre paiement pour la facture {{ $payment->invoice_number }}.

═══════════════════════════════════════
DÉTAILS DU PAIEMENT
═══════════════════════════════════════

💰 Montant payé: {{ number_format($payment->amount, 2) }} DH
📅 Date du paiement: {{ \Carbon\Carbon::parse($payment->date)->format('d/m/Y') }}
💳 Méthode de paiement: {{ $methodLabels[$payment->method] ?? $payment->method }}
🔖 Référence: {{ $payment->reference ?? 'Non spécifiée' }}
👤 Client: {{ $payment->client_name }}
📄 Numéro de facture: {{ $payment->invoice_number }}

@if($payment->notes)
📝 Notes:
{{ $payment->notes }}

@endif
═══════════════════════════════════════

Ce paiement a été enregistré avec succès dans notre système.

Merci pour votre confiance !

Cordialement,
L'équipe de gestion</textarea>
                    </div>

                    <!-- Include Receipt Checkbox -->
                    <div class="flex items-center gap-3 p-4 bg-blue-50 rounded-xl border border-blue-200">
                        <input
                            type="checkbox"
                            id="includeReceipt"
                            name="include_pdf"
                            checked="checked"
                            class="w-5 h-5 text-blue-600 rounded focus:ring-2 focus:ring-blue-500"
                        >
                        <label for="includeReceipt" class="text-sm font-bold text-gray-700 cursor-pointer">
                            Joindre le reçu de paiement en PDF
                        </label>
                    </div>

                    <!-- Email History -->
                    <div id="emailHistory" class="hidden">
                        <h4 class="font-bold text-gray-700 mb-2">Historique d'envoi</h4>
                        <div class="space-y-2 max-h-40 overflow-y-auto p-2">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex gap-3 pt-4">
                        <button
                            type="button"
                            onclick="closeEmailModal()"
                            class="flex-1 px-6 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-bold transition-all"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            id="sendEmailBtn"
                            class="flex-1 px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl font-bold transition-all flex items-center justify-center gap-2"
                        >
                            <i data-lucide="send" class="w-5 h-5"></i>
                            Envoyer l'email
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-6xl mx-auto">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div class="flex items-center gap-4">
                    <a href="{{ route('payments.index') }}" class="p-3 bg-white rounded-2xl shadow-lg hover:shadow-xl transition-all border-2 border-gray-100">
                        <i data-lucide="arrow-left" class="w-6 h-6 text-gray-700"></i>
                    </a>
                    <div>
                        <h1 class="text-4xl font-black bg-gradient-to-r from-gray-900 via-emerald-800 to-green-900 bg-clip-text text-transparent">
                            Détails du Paiement
                        </h1>
                        <p class="text-gray-600 mt-1 font-medium">
                            Référence: <span class="font-bold text-gray-900">{{ $payment->reference ?? 'Non spécifiée' }}</span>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('payments.edit', $payment->id) }}" class="flex items-center gap-2 px-5 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-2xl hover:shadow-xl hover:scale-105 transition-all font-bold">
                        <i data-lucide="edit" class="w-5 h-5"></i>
                        Modifier
                    </a>
                    <button onclick="window.print()" class="flex items-center gap-2 px-5 py-3 bg-gradient-to-r from-gray-700 to-gray-900 text-white rounded-2xl hover:shadow-xl hover:scale-105 transition-all font-bold">
                        <i data-lucide="printer" class="w-5 h-5"></i>
                        Imprimer
                    </button>
                    <button onclick="showDeleteModal()" class="flex items-center gap-2 px-5 py-3 bg-gradient-to-r from-red-600 to-pink-600 text-white rounded-2xl hover:shadow-xl hover:scale-105 transition-all font-bold">
                        <i data-lucide="trash-2" class="w-5 h-5"></i>
                        Supprimer
                    </button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column - Payment Details -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Payment Card -->
                <div class="bg-white rounded-3xl shadow-2xl border-2 border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-600 to-green-600 p-8 text-white">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div>
                                <p class="text-sm opacity-90 font-semibold">PAIEMENT CONFIRMÉ</p>
                                <h2 class="text-3xl font-black mt-2">{{ number_format($payment->amount, 2) }} DH</h2>
                            </div>
                            <div class="flex items-center gap-2">
                                <i data-lucide="check-circle" class="w-8 h-8"></i>
                                <span class="text-xl font-bold">Paiement réussi</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-bold text-gray-500 mb-2">Date du paiement</label>
                                <div class="flex items-center gap-3 p-4 bg-gray-50 rounded-2xl border border-gray-200">
                                    <i data-lucide="calendar" class="w-5 h-5 text-gray-400"></i>
                                    <span class="text-lg font-bold text-gray-900">{{ \Carbon\Carbon::parse($payment->date)->isoFormat('dddd D MMMM YYYY') }}</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-500 mb-2">Méthode de paiement</label>
                                <div class="flex items-center gap-3 p-4 rounded-2xl border {{ $methodColors[$payment->method] ?? 'bg-gray-50 border-gray-200' }}">
                                    <i data-lucide="credit-card" class="w-5 h-5"></i>
                                    <div>
                                        <span class="text-lg font-bold">{{ $methodLabels[$payment->method] ?? $payment->method }}</span>
                                        <div class="text-sm opacity-75">
                                            {{ $methodIcons[$payment->method] ?? '🔄' }} {{ $payment->reference ? "Réf: {$payment->reference}" : '' }}
                                        </div>
                                    </div>
                                </div>
                                @if($payment->reference)
                                <button onclick="copyToClipboard('{{ $payment->reference }}')" class="mt-2 flex items-center gap-1 text-sm text-blue-600 hover:text-blue-800 hover:bg-blue-50 px-2 py-1 rounded">
                                    <i data-lucide="copy" class="w-4 h-4"></i>
                                    Copier la référence
                                </button>
                                @endif
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-500 mb-2">Facture</label>
                                <div class="flex items-center gap-3 p-4 bg-gray-50 rounded-2xl border border-gray-200">
                                    <i data-lucide="file-text" class="w-5 h-5 text-gray-400"></i>
                                    <span class="text-lg font-bold text-gray-900">{{ $payment->invoice_number }}</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-500 mb-2">Client</label>
                                <div class="flex items-center gap-3 p-4 bg-gray-50 rounded-2xl border border-gray-200">
                                    <i data-lucide="user" class="w-5 h-5 text-gray-400"></i>
                                    <span class="text-lg font-bold text-gray-900">{{ $payment->client_name }}</span>
                                </div>
                            </div>
                        </div>

                        @if($payment->notes)
                        <div class="mt-8">
                            <label class="block text-sm font-bold text-gray-500 mb-2">Notes</label>
                            <div class="p-6 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-2xl border border-blue-200">
                                <p class="text-gray-700 whitespace-pre-wrap">{{ $payment->notes }}</p>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Invoice Details -->
                @if($invoice)
                <div class="bg-white rounded-3xl shadow-xl border-2 border-gray-100 p-8">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-black text-gray-900 flex items-center gap-3">
                            <i data-lucide="file-text" class="w-6 h-6 text-blue-500"></i>
                            Détails de la Facture
                        </h3>
                        <a href="{{ route('invoices.show', $invoice->id) }}" class="flex items-center gap-2 px-4 py-2 text-sm font-bold text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-xl transition-all">
                            Voir la facture
                            <i data-lucide="external-link" class="w-4 h-4"></i>
                        </a>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-500 font-semibold">Numéro</p>
                            <p class="text-lg font-bold text-gray-900">{{ $invoice->numero }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 font-semibold">Date</p>
                            <p class="text-lg font-bold text-gray-900">
                                {{ \Carbon\Carbon::parse($invoice->date)->format('d/m/Y') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 font-semibold">Montant Total</p>
                            <p class="text-lg font-bold text-emerald-700">
                                {{ number_format($invoice->montant_ttc ?? $invoice->total, 2) }} DH
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 font-semibold">Statut</p>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold {{ $invoice->statut === 'payée' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                {{ $invoice->statut ?? 'en attente' }}
                            </span>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Right Column - Actions & Info -->
            <div class="space-y-8">
                <!-- Quick Actions -->
                <div class="bg-white rounded-3xl shadow-xl border-2 border-gray-100 p-6">
                    <h3 class="text-lg font-black text-gray-900 mb-4">Actions rapides</h3>
                    <div class="space-y-3">
                        <a href="{{ route('payments.download-receipt', $payment->id) }}" class="w-full flex items-center justify-center gap-3 px-4 py-3 bg-gradient-to-r from-emerald-50 to-green-50 text-emerald-700 rounded-xl hover:shadow-md transition-all font-bold border border-emerald-200">
                            <i data-lucide="download" class="w-5 h-5"></i>
                            Télécharger le reçu
                        </a>
                        <button onclick="openEmailModal()" class="w-full flex items-center justify-center gap-3 px-4 py-3 bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-700 rounded-xl hover:shadow-md transition-all font-bold border border-blue-200">
                            <i data-lucide="mail" class="w-5 h-5"></i>
                            Envoyer par email
                        </button>
                        <button onclick="sharePayment()" class="w-full flex items-center justify-center gap-3 px-4 py-3 bg-gradient-to-r from-purple-50 to-pink-50 text-purple-700 rounded-xl hover:shadow-md transition-all font-bold border border-purple-200 hover:from-purple-100 hover:to-pink-100">
                            <i data-lucide="share-2" class="w-5 h-5"></i>
                            Partager
                        </button>
                        <button onclick="sendReminder()" class="w-full flex items-center justify-center gap-3 px-4 py-3 bg-gradient-to-r from-green-50 to-teal-50 text-green-700 rounded-xl hover:shadow-md transition-all font-bold border border-green-200">
                            <i data-lucide="message-square" class="w-5 h-5"></i>
                            Envoyer un rappel
                        </button>
                    </div>
                </div>

                <!-- Payment Information -->
                <div class="bg-white rounded-3xl shadow-xl border-2 border-gray-100 p-6">
                    <h3 class="text-lg font-black text-gray-900 mb-4">Informations</h3>
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-gray-500 font-semibold">ID du paiement</p>
                            <p class="text-base font-bold text-gray-900 font-mono">{{ $payment->id }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 font-semibold">Date de création</p>
                            <p class="text-base font-bold text-gray-900">
                                {{ \Carbon\Carbon::parse($payment->created_at)->isoFormat('D MMMM YYYY [à] HH:mm') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 font-semibold">ID de la facture</p>
                            <p class="text-base font-bold text-gray-900">{{ $payment->invoice_id ?? 'Non spécifié' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Status Badge -->
                <div class="bg-gradient-to-br from-emerald-600 to-green-600 rounded-3xl shadow-2xl p-8 text-center text-white">
                    <div class="w-20 h-20 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-lucide="check-circle" class="w-10 h-10"></i>
                    </div>
                    <h4 class="text-xl font-black mb-2">Paiement confirmé</h4>
                    <p class="text-sm opacity-90">
                        Ce paiement a été enregistré avec succès dans le système.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-3xl shadow-2xl p-8 max-w-md w-full">
        <div class="text-center mb-6">
            <div class="w-20 h-20 bg-gradient-to-br from-red-100 to-pink-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="trash-2" class="w-8 h-8 text-red-600"></i>
            </div>
            <h3 class="text-2xl font-black text-gray-900 mb-2">Supprimer le paiement</h3>
            <p class="text-gray-600">Êtes-vous sûr de vouloir supprimer ce paiement ? Cette action est irréversible.</p>
        </div>
        <form action="{{ route('payments.destroy', $payment->id) }}" method="POST" class="flex gap-3">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteModal()" class="flex-1 px-6 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-xl font-bold transition-all">
                Annuler
            </button>
            <button type="submit" class="flex-1 px-6 py-3 bg-gradient-to-r from-red-600 to-pink-600 hover:from-red-700 hover:to-pink-700 text-white rounded-xl font-bold transition-all">
                Supprimer
            </button>
        </form>
    </div>
</div>

<!-- Email Templates -->
<template id="reminderModal">
    <!-- Reminder modal content -->
</template>

@endsection

@section('scripts')
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
<script>
    // Initialize Lucide icons
    lucide.createIcons();

    // Email functionality
    let emailModal = document.getElementById('emailModal');
    let deleteModal = document.getElementById('deleteModal');
    
    function openEmailModal() {
        emailModal.classList.remove('hidden');
        emailModal.classList.add('flex');
        loadEmailHistory();
    }
    
    function closeEmailModal() {
        emailModal.classList.add('hidden');
        emailModal.classList.remove('flex');
    }
    
    function showDeleteModal() {
        deleteModal.classList.remove('hidden');
        deleteModal.classList.add('flex');
    }
    
    function closeDeleteModal() {
        deleteModal.classList.add('hidden');
        deleteModal.classList.remove('flex');
    }
    
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            showToast('Référence copiée !', 'success');
        });
    }
    
    function sharePayment() {
        if (navigator.share) {
            navigator.share({
                title: 'Reçu de paiement - {{ $payment->invoice_number }}',
                text: 'Paiement de {{ number_format($payment->amount, 2) }} DH pour la facture {{ $payment->invoice_number }}',
                url: window.location.href,
            });
        } else {
            copyToClipboard(window.location.href);
            showToast('Lien copié dans le presse-papier !', 'success');
        }
    }
    
    async function loadEmailHistory() {
        try {
            const response = await fetch(`{{ route('payment.email-history', $payment->id) }}`);
            const data = await response.json();
            
            if (data.success && data.data.length > 0) {
                const historyDiv = document.getElementById('emailHistory');
                const container = historyDiv.querySelector('div');
                container.innerHTML = '';
                
                data.data.forEach(email => {
                    const statusColor = email.status === 'sent' ? 'bg-green-100 text-green-800' : 
                                     email.status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800';
                    
                    const item = document.createElement('div');
                    item.className = 'p-2 border rounded-lg';
                    item.innerHTML = `
                        <div class="flex justify-between">
                            <span class="font-medium">${email.recipient}</span>
                            <span class="px-2 py-1 rounded text-xs ${statusColor}">${email.status}</span>
                        </div>
                        <div class="text-sm text-gray-600">${email.subject}</div>
                        <div class="text-xs text-gray-500">${new Date(email.sent_at).toLocaleString()}</div>
                    `;
                    container.appendChild(item);
                });
                
                historyDiv.classList.remove('hidden');
            }
        } catch (error) {
            console.error('Error loading email history:', error);
        }
    }
    
    async function sendReminder() {
        // Show reminder type selection modal
        const type = prompt('Type de rappel:\n1. Gentle (Douce)\n2. Friendly (Amicale)\n3. Urgent', 'gentle');
        
        if (!type) return;
        
        try {
            const response = await fetch(`{{ route('payment.send-reminder') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    payment_id: {{ $payment->id }},
                    to: '{{ $clientEmail ?? "" }}',
                    reminder_type: type
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                showToast('Rappel envoyé avec succès !', 'success');
            } else {
                showToast('Erreur lors de l\'envoi du rappel', 'error');
            }
        } catch (error) {
            console.error('Error sending reminder:', error);
            showToast('Erreur lors de l\'envoi du rappel', 'error');
        }
    }
    
    function showToast(message, type = 'info') {
        // Implement toast notification
        const toast = document.createElement('div');
        toast.className = `fixed top-4 right-4 px-6 py-3 rounded-xl font-bold text-white ${
            type === 'success' ? 'bg-green-500' : 
            type === 'error' ? 'bg-red-500' : 'bg-blue-500'
        }`;
        toast.textContent = message;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }
    
    // Handle email form submission
    document.getElementById('emailForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const sendBtn = document.getElementById('sendEmailBtn');
        const originalText = sendBtn.innerHTML;
        
        sendBtn.innerHTML = `
            <div class="animate-spin rounded-full h-5 w-5 border-b-2 border-white"></div>
            Envoi en cours...
        `;
        sendBtn.disabled = true;
        
        try {
            const response = await fetch(this.action, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showToast('Email envoyé avec succès !', 'success');
                closeEmailModal();
                loadEmailHistory();
            } else {
                showToast('Erreur: ' + (data.message || 'Échec de l\'envoi'), 'error');
            }
        } catch (error) {
            showToast('Erreur de connexion', 'error');
        } finally {
            sendBtn.innerHTML = originalText;
            sendBtn.disabled = false;
        }
    });
    
    // Close modals on escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeEmailModal();
            closeDeleteModal();
        }
    });
</script>
@endsection

@push('styles')
<style>
    @media print {
        .no-print {
            display: none !important;
        }
        body {
            background: white !important;
        }
        .bg-gradient-to-br {
            background: white !important;
        }
    }
    
    /* Custom scrollbar for email history */
    #emailHistory div {
        scrollbar-width: thin;
        scrollbar-color: #3b82f6 #e5e7eb;
    }
    
    #emailHistory div::-webkit-scrollbar {
        width: 6px;
    }
    
    #emailHistory div::-webkit-scrollbar-track {
        background: #e5e7eb;
        border-radius: 3px;
    }
    
    #emailHistory div::-webkit-scrollbar-thumb {
        background-color: #3b82f6;
        border-radius: 3px;
    }
</style>
@endpush