@extends('layouts.app')

@section('title', 'GTB Admin | Email Campaigns')

@section('content')
<section class="mx-auto w-[95%] max-w-7xl py-10">
    @include('admin.partials.nav', [
        'title' => 'Email Campaigns',
        'subtitle' => 'Manage newsletter subscribers and send promotional campaigns.',
        'active' => 'email-campaigns',
    ])

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Total Subscribers</p>
            <p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format((int) ($stats['total_subscribers'] ?? 0)) }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Active Subscribers</p>
            <p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format((int) ($stats['active_subscribers'] ?? 0)) }}</p>
        </div>
        <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-4">
            <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Sent Campaigns</p>
            <p class="mt-1 text-2xl font-bold text-[#D4C7BB]">{{ number_format((int) ($stats['sent_campaigns'] ?? 0)) }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-12">
        <div
            class="lg:col-span-5 rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5"
            x-data="emailCampaignBuilder(
                @js(($templates ?? collect())->values()->all()),
                @js([
                    'subject' => old('subject', ''),
                    'template_category' => old('template_category', 'general'),
                    'saved_template_id' => session('saved_template_id', ''),
                    'send_now' => (bool) old('send_now', false),
                    'builder_title' => old('builder_title', 'Campaign Update'),
                    'builder_intro' => old('builder_intro', 'Hello from GTB. We have something new for you.'),
                    'builder_body' => old('builder_body', 'Write your campaign message here. Keep it short and clear.'),
                    'builder_image_url' => old('builder_image_url', ''),
                    'builder_button_text' => old('builder_button_text', 'Shop Now'),
                    'builder_button_url' => old('builder_button_url', ''),
                    'builder_footer_note' => old('builder_footer_note', 'This email was sent by GTB.'),
                    'advanced_html' => old('content', ''),
                ])
            )"
        >
            <h2 class="text-lg font-semibold text-[#E2D9D2]">Create Campaign</h2>
            <p class="mt-1 text-sm text-[#A89C91]">Save as draft or send now to active subscribers.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-lg border border-[#B22222]/40 bg-[#1a0f0f] px-3 py-2 text-sm text-[#F2B9B9]">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('admin.email-campaigns.store') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Subject</label>
                    <input name="subject" x-model="subject" required maxlength="180" class="h-10 w-full rounded-md border border-[#312531] bg-[#111111] px-3 text-sm text-[#D5CAC0]">
                </div>

                @if (($templates ?? collect())->count() > 0)
                    <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                        <div class="mb-2 grid gap-2 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Reusable Template</label>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Filter Category</label>
                                <select x-model="templateFilterCategory" class="h-9 w-full rounded-md border border-[#312531] bg-[#0f0f0f] px-2 text-xs text-[#D5CAC0]">
                                    <option value="all">All</option>
                                    <option value="general">General</option>
                                    <option value="product-launch">Product Launch</option>
                                    <option value="promo">Promo</option>
                                    <option value="event">Event</option>
                                </select>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <select x-model="selectedTemplateId" class="h-10 flex-1 rounded-md border border-[#312531] bg-[#0f0f0f] px-3 text-sm text-[#D5CAC0]">
                                <option value="">Select a template</option>
                                <template x-for="template in filteredTemplates()" :key="template.id">
                                    <option :value="template.id" x-text="`[${categoryLabel(template.category)}] ${template.name}`"></option>
                                </template>
                            </select>
                            <button type="button" @click="applyTemplate" class="rounded-md border border-[#E74F98]/40 bg-[#161116] px-3 py-2 text-xs text-[#CEC0B3]">Apply</button>
                            <button type="button" @click="prepareTemplateSend(selectedTemplateId)" class="rounded-md border border-[#22c55e]/40 bg-[#102114] px-3 py-2 text-xs text-[#86efac]">Apply + Send</button>
                            <button type="button" @click="openTemplateEditor" class="rounded-md border border-[#60a5fa]/40 bg-[#0f1522] px-3 py-2 text-xs text-[#bfdbfe]">Edit</button>
                        </div>
                    </div>
                @endif

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label class="block text-xs uppercase tracking-[0.16em] text-[#BAAFA5]">Campaign Body (Easy Editor)</label>
                        <label class="inline-flex items-center gap-2 text-xs text-[#BAAFA5]"><input type="checkbox" x-model="advancedMode" class="accent-[#E74F98]">Advanced HTML mode</label>
                    </div>

                    <div x-show="!advancedMode" class="space-y-3">
                        <input type="text" x-model="builder_title" name="builder_title" maxlength="180" placeholder="Headline" class="h-10 w-full rounded-md border border-[#312531] bg-[#111111] px-3 text-sm text-[#D5CAC0]">
                        <textarea x-model="builder_intro" name="builder_intro" rows="2" maxlength="2000" placeholder="Short intro" class="w-full rounded-md border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#D5CAC0]"></textarea>
                        <textarea x-model="builder_body" name="builder_body" rows="6" maxlength="15000" placeholder="Main message" class="w-full rounded-md border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#D5CAC0]"></textarea>
                        <div class="space-y-2">
                            <label class="block text-xs uppercase tracking-[0.14em] text-[#8B807B]">Campaign image (optional upload)</label>
                            <input type="file" name="builder_image" accept="image/*" @change="onImageSelected($event)" class="block w-full rounded-md border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#D5CAC0] file:mr-3 file:rounded file:border-0 file:bg-[#150F15] file:px-3 file:py-1 file:text-xs file:text-[#CEC0B3]">
                            <p class="text-[11px] text-[#8B807B]">Choose an image file. It will be uploaded and embedded automatically.</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" x-model="builder_button_text" name="builder_button_text" maxlength="80" placeholder="Button text (optional)" class="h-10 w-full rounded-md border border-[#312531] bg-[#111111] px-3 text-sm text-[#D5CAC0]">
                            <input type="url" x-model="builder_button_url" name="builder_button_url" maxlength="2000" placeholder="Button URL (optional)" class="h-10 w-full rounded-md border border-[#312531] bg-[#111111] px-3 text-sm text-[#D5CAC0]">
                        </div>
                        <textarea x-model="builder_footer_note" name="builder_footer_note" rows="2" maxlength="2000" placeholder="Footer note (optional)" class="w-full rounded-md border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#D5CAC0]"></textarea>

                        <input type="hidden" name="builder_image_url" :value="builder_image_url">
                        <input type="hidden" name="content" :value="builderHtml()">

                        <div class="rounded-lg border border-[#281F28] bg-[#111111] p-3">
                            <p class="mb-2 text-xs uppercase tracking-[0.14em] text-[#8B807B]">Live Preview</p>
                            <div class="rounded bg-white p-4 text-[#111]" x-html="builderHtml()"></div>
                        </div>
                    </div>

                    <div x-show="advancedMode" class="space-y-2" style="display:none;">
                        <textarea x-model="advancedHtml" name="content" rows="10" maxlength="20000" placeholder="Paste custom HTML body" class="w-full rounded-md border border-[#312531] bg-[#111111] px-3 py-2 text-sm text-[#D5CAC0]"></textarea>
                        <p class="text-[11px] text-[#8B807B]">Optional placeholder: <code>{unsubscribe_link}</code>.</p>
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-[#BAAFA5]"><input type="checkbox" name="send_now" value="1" x-model="sendNow" class="accent-[#E74F98]">Send now</label>
                <button class="lux-btn-primary w-full rounded-md py-2 text-sm" type="submit">Save Campaign</button>
            </form>

            <div class="mt-6 rounded-xl border border-[#281F28] bg-[#0d0d0d] p-4">
                <h3 class="text-sm font-semibold text-[#E2D9D2]">Save Current Setup as Template</h3>
                <p class="mt-1 text-xs text-[#8B807B]">After saving, click <span class="text-[#86efac]">Use + Send</span> to load it and send immediately.</p>
                <form action="{{ route('admin.email-campaigns.templates.store') }}" method="POST" class="mt-3 space-y-2">
                    @csrf
                    <input type="text" name="name" maxlength="120" required placeholder="Template name" class="h-10 w-full rounded-md border border-[#312531] bg-[#111111] px-3 text-sm text-[#D5CAC0]">
                    <select name="category" x-model="template_category" class="h-10 w-full rounded-md border border-[#312531] bg-[#111111] px-3 text-sm text-[#D5CAC0]">
                        <option value="general">General</option>
                        <option value="product-launch">Product Launch</option>
                        <option value="promo">Promo</option>
                        <option value="event">Event</option>
                    </select>

                    <input type="hidden" name="builder_title" :value="builder_title">
                    <input type="hidden" name="builder_intro" :value="builder_intro">
                    <input type="hidden" name="builder_body" :value="builder_body">
                    <input type="hidden" name="builder_image_url" :value="builder_image_url">
                    <input type="hidden" name="builder_button_text" :value="builder_button_text">
                    <input type="hidden" name="builder_button_url" :value="builder_button_url">
                    <input type="hidden" name="builder_footer_note" :value="builder_footer_note">
                    <input type="hidden" name="advanced_html" :value="advancedMode ? advancedHtml : ''">

                    <button class="rounded-md border border-[#E74F98]/40 bg-[#161116] px-3 py-2 text-xs text-[#CEC0B3]" type="submit">Save Template</button>
                </form>

                <form
                    x-show="editingTemplateId"
                    style="display:none;"
                    :action="editingTemplateId ? '{{ url('/admin/email-campaigns/templates') }}/' + editingTemplateId + '/update' : '#'"
                    method="POST"
                    class="mt-3 space-y-2 rounded-md border border-[#1d3c5e] bg-[#0b1422] p-3"
                >
                    @csrf
                    <p class="text-xs uppercase tracking-[0.14em] text-[#9cc6ff]">Edit Selected Template</p>
                    <input type="text" name="name" x-model="editingTemplateName" maxlength="120" required placeholder="Template name" class="h-10 w-full rounded-md border border-[#29507a] bg-[#111111] px-3 text-sm text-[#D5CAC0]">
                    <select name="category" x-model="editingTemplateCategory" class="h-10 w-full rounded-md border border-[#29507a] bg-[#111111] px-3 text-sm text-[#D5CAC0]">
                        <option value="general">General</option>
                        <option value="product-launch">Product Launch</option>
                        <option value="promo">Promo</option>
                        <option value="event">Event</option>
                    </select>

                    <input type="hidden" name="builder_title" :value="builder_title">
                    <input type="hidden" name="builder_intro" :value="builder_intro">
                    <input type="hidden" name="builder_body" :value="builder_body">
                    <input type="hidden" name="builder_image_url" :value="builder_image_url">
                    <input type="hidden" name="builder_button_text" :value="builder_button_text">
                    <input type="hidden" name="builder_button_url" :value="builder_button_url">
                    <input type="hidden" name="builder_footer_note" :value="builder_footer_note">
                    <input type="hidden" name="advanced_html" :value="advancedMode ? advancedHtml : ''">

                    <div class="flex gap-2">
                        <button class="rounded-md border border-[#60a5fa]/40 bg-[#0f1522] px-3 py-2 text-xs text-[#bfdbfe]" type="submit">Save Changes</button>
                        <button class="rounded-md border border-[#334155] bg-[#0f172a] px-3 py-2 text-xs text-[#cbd5e1]" type="button" @click="closeTemplateEditor">Cancel</button>
                    </div>
                </form>

                @if (($templates ?? collect())->count() > 0)
                    <div class="mt-4 space-y-2">
                        <p class="text-xs uppercase tracking-[0.14em] text-[#8B807B]">Manage Templates</p>
                        @foreach (($templates ?? collect()) as $template)
                            <div class="flex items-center justify-between rounded-md border border-[#281F28] bg-[#111111] px-3 py-2 text-sm text-[#C5BAB1]">
                                <span>[{{ ucwords(str_replace('-', ' ', $template['category'] ?? 'general')) }}] {{ $template['name'] }}</span>
                                <div class="flex items-center gap-3">
                                    <button type="button" @click="selectAndApplyTemplate('{{ $template['id'] }}')" class="text-xs text-[#CEC0B3] hover:text-[#DACFC6]">Use</button>
                                    <button type="button" @click="prepareTemplateSend('{{ $template['id'] }}')" class="text-xs text-[#86efac] hover:text-[#bbf7d0]">Use + Send</button>
                                    <form action="{{ route('admin.email-campaigns.templates.delete', ['templateId' => $template['id']]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-xs text-[#E2A4A4] hover:text-[#F2B9B9]">Delete</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="lg:col-span-7 space-y-6">
            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-[#E2D9D2]">Recent Campaigns</h2>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-[#281F28] text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                                <th class="px-3 py-2">Subject</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="px-3 py-2">Delivery</th>
                                <th class="px-3 py-2">Sent At</th>
                                <th class="px-3 py-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($campaigns as $campaign)
                                <tr class="border-b border-[#1B161B] text-[#D5CBC2]">
                                    <td class="px-3 py-2">
                                        <p class="font-semibold">{{ $campaign->subject }}</p>
                                        <p class="text-xs text-[#8B807B]">By {{ optional($campaign->creator)->name ?? 'System' }}</p>
                                    </td>
                                    <td class="px-3 py-2 uppercase">{{ $campaign->status }}</td>
                                    <td class="px-3 py-2 text-xs text-[#A19690]">{{ (int) $campaign->sent_count }} sent / {{ (int) $campaign->failed_count }} failed</td>
                                    <td class="px-3 py-2 text-xs text-[#A19690]">{{ $campaign->sent_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td class="px-3 py-2 text-xs">
                                        @if (in_array((string) $campaign->status, ['draft', 'failed'], true))
                                            <form action="{{ route('admin.email-campaigns.send', ['campaign' => $campaign->id]) }}" method="POST" onsubmit="return confirm('Send this campaign to all active subscribers now?');">
                                                @csrf
                                                <button type="submit" class="rounded-md border border-[#22c55e]/40 bg-[#102114] px-2 py-1 text-xs font-semibold text-[#86efac] hover:bg-[#13301c]">Send</button>
                                            </form>
                                        @elseif ((string) $campaign->status === 'sending')
                                            <span class="text-[#8B807B]">Sending...</span>
                                        @else
                                            <span class="text-[#8B807B]">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-6 text-center text-[#A89C91]">No campaigns yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $campaigns->links() }}</div>
            </div>

            <div class="rounded-xl border border-[#281F28] bg-[#0f0f0f] p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-[#E2D9D2]">Subscribers</h2>
                    <div class="flex gap-2">
                        @foreach (['all' => 'All', 'active' => 'Active', 'unsubscribed' => 'Unsubscribed'] as $key => $label)
                            <a href="{{ route('admin.email-campaigns.index', ['subscriber_status' => $key]) }}" class="rounded-full border px-3 py-1 text-xs {{ ($subscriberStatus ?? 'all') === $key ? 'border-[#E74F98]/55 bg-[#231A23] text-[#CFC1B4]' : 'border-[#312531] bg-[#111111] text-[#A89C91]' }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-[#281F28] text-left text-xs uppercase tracking-[0.14em] text-[#8B807B]">
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Email</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="px-3 py-2">Subscribed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($subscribers as $subscriber)
                                <tr class="border-b border-[#1B161B] text-[#D5CBC2]">
                                    <td class="px-3 py-2">{{ $subscriber->name ?: '-' }}</td>
                                    <td class="px-3 py-2">{{ $subscriber->email }}</td>
                                    <td class="px-3 py-2 uppercase">{{ $subscriber->status }}</td>
                                    <td class="px-3 py-2 text-xs text-[#A19690]">{{ $subscriber->subscribed_at?->format('d M Y H:i') ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-6 text-center text-[#A89C91]">No subscribers found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $subscribers->links() }}</div>
            </div>
        </div>
    </div>
</section>

<script>
    window.emailCampaignBuilder = function (templates, oldInput) {
        return {
            savedTemplates: Array.isArray(templates) ? templates : [],
            selectedTemplateId: '',
            templateFilterCategory: 'all',
            subject: oldInput.subject || '',
            sendNow: !!oldInput.send_now,
            savedTemplateId: oldInput.saved_template_id || '',
            template_category: oldInput.template_category || 'general',
            builder_title: oldInput.builder_title || 'Campaign Update',
            builder_intro: oldInput.builder_intro || 'Hello from GTB. We have something new for you.',
            builder_body: oldInput.builder_body || 'Write your campaign message here. Keep it short and clear.',
            builder_image_url: oldInput.builder_image_url || '',
            builder_button_text: oldInput.builder_button_text || 'Shop Now',
            builder_button_url: oldInput.builder_button_url || '',
            builder_footer_note: oldInput.builder_footer_note || 'This email was sent by GTB.',
            advancedMode: false,
            advancedHtml: oldInput.advanced_html || '',
            previewImageDataUrl: '',
            editingTemplateId: '',
            editingTemplateName: '',
            editingTemplateCategory: 'general',
            init() {
                this.advancedMode = this.advancedHtml !== '';
                if (this.savedTemplateId) {
                    this.selectAndApplyTemplate(this.savedTemplateId);
                }
            },
            filteredTemplates() {
                if (this.templateFilterCategory === 'all') {
                    return this.savedTemplates;
                }

                return this.savedTemplates.filter((template) => {
                    const category = (template.category || 'general').trim();
                    return category === this.templateFilterCategory;
                });
            },
            categoryLabel(category) {
                const value = String(category || 'general').replace(/-/g, ' ');
                return value.charAt(0).toUpperCase() + value.slice(1);
            },
            applyTemplate() {
                const template = this.savedTemplates.find((item) => String(item.id) === String(this.selectedTemplateId));
                if (!template) {
                    return;
                }

                this.builder_title = template.builder_title || '';
                this.builder_intro = template.builder_intro || '';
                this.builder_body = template.builder_body || '';
                this.builder_image_url = template.builder_image_url || '';
                this.previewImageDataUrl = '';
                this.builder_button_text = template.builder_button_text || '';
                this.builder_button_url = template.builder_button_url || '';
                this.builder_footer_note = template.builder_footer_note || '';
                this.advancedHtml = template.advanced_html || '';
                this.advancedMode = this.advancedHtml !== '';
            },
            selectAndApplyTemplate(templateId) {
                if (!templateId) {
                    return;
                }

                this.selectedTemplateId = String(templateId);
                this.applyTemplate();
            },
            prepareTemplateSend(templateId) {
                if (!templateId) {
                    return;
                }

                this.selectAndApplyTemplate(templateId);
                const selected = this.savedTemplates.find((item) => String(item.id) === String(this.selectedTemplateId));
                if (selected && (!this.subject || this.subject.trim() === '')) {
                    this.subject = selected.name || 'Campaign Update';
                }
                this.sendNow = true;
            },
            onImageSelected(event) {
                const input = event && event.target ? event.target : null;
                const file = input && input.files && input.files[0] ? input.files[0] : null;
                if (!file) {
                    this.previewImageDataUrl = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = () => {
                    this.previewImageDataUrl = typeof reader.result === 'string' ? reader.result : '';
                };
                reader.onerror = () => {
                    this.previewImageDataUrl = '';
                };
                reader.readAsDataURL(file);
            },
            openTemplateEditor() {
                const template = this.savedTemplates.find((item) => String(item.id) === String(this.selectedTemplateId));
                if (!template) {
                    return;
                }

                this.editingTemplateId = template.id;
                this.editingTemplateName = template.name || '';
                this.editingTemplateCategory = template.category || 'general';
                this.applyTemplate();
            },
            closeTemplateEditor() {
                this.editingTemplateId = '';
                this.editingTemplateName = '';
                this.editingTemplateCategory = 'general';
            },
            escapeHtml(value) {
                return (value || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            },
            builderHtml() {
                const title = this.escapeHtml(this.builder_title || 'Campaign Update');
                const intro = this.escapeHtml(this.builder_intro || '').replace(/\n/g, '<br>');
                const body = this.escapeHtml(this.builder_body || '').replace(/\n/g, '<br>');
                const footer = this.escapeHtml(this.builder_footer_note || '').replace(/\n/g, '<br>');
                const imageSource = this.previewImageDataUrl || this.builder_image_url || '';
                const image = /^(https?:\/\/|data:image\/)/i.test(imageSource)
                    ? `<p style='margin:0 0 20px;'><img src='${imageSource}' alt='Campaign image' style='display:block;width:100%;height:auto;border-radius:10px;'></p>`
                    : '';
                const cta = this.builder_button_text && this.builder_button_url && /^https?:\/\//i.test(this.builder_button_url)
                    ? `<p style='margin:24px 0 0;'><a href='${this.builder_button_url}' style='display:inline-block;background:#111111;color:#E2D9D2;text-decoration:none;padding:12px 18px;border-radius:8px;border:1px solid #281F28;'>${this.escapeHtml(this.builder_button_text)}</a></p>`
                    : '';

                return `<div style='font-family:Arial,sans-serif;font-size:14px;line-height:1.7;color:#222;'>\n<h2 style='margin:0 0 12px;color:#111;'>${title}</h2>\n${intro ? `<p style='margin:0 0 14px;'>${intro}</p>` : ''}\n${image}\n${body ? `<p style='margin:0;'>${body}</p>` : ''}\n${cta}\n${footer ? `<p style='margin:20px 0 0;font-size:12px;color:#666;'>${footer}</p>` : ''}\n<p style='margin:20px 0 0;font-size:12px;color:#777;'>To stop receiving these emails, use: {unsubscribe_link}</p>\n</div>`;
            },
        };
    };
</script>
@endsection
