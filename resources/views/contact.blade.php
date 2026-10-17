<x-layouts.app title="Contact Us | FreshMark Dry Cleaners">

@php
    // Fetch global settings directly from the database
    $settings = \App\Models\Setting::first() ?? (object)[];
@endphp

<div class="w-full font-sans text-slate-800 bg-[#F4F5F7] min-h-screen">
      
    <!-- =========================================
         1. HERO SECTION
    ========================================= -->
    <section class="relative bg-white border-b border-slate-200 overflow-hidden">
        <div class="absolute inset-0 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:16px_16px] opacity-30"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 md:py-28 relative z-10">
            <div class="max-w-3xl">
                <span class="inline-block py-1 px-3 rounded-sm bg-orange-50 text-[#f97316] text-xs font-semibold uppercase tracking-widest mb-6 border border-orange-100">
                    Get in Touch
                </span>
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-semibold text-[#1A1C4B] tracking-tight leading-tight mb-6">
                    We'd Love to Hear From You.
                </h1>
                <p class="text-base md:text-lg text-slate-500 font-normal leading-relaxed max-w-2xl">
                    Have questions about our laundry services, pricing, or need support with an ongoing order? Reach out and our team will assist you immediately.
                </p>
            </div>
        </div>
    </section>

    <!-- =========================================
         2. SPLIT CONTACT SECTION
    ========================================= -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-20 items-start">
            
            <!-- LEFT: Information Cards -->
            <div class="space-y-8">
                <div>
                    <span class="text-xs font-semibold text-[#f97316] uppercase tracking-widest block mb-2">Direct Channels</span>
                    <h2 class="text-3xl font-semibold text-[#1A1C4B] tracking-tight mb-4">Let's Start a Conversation</h2>
                    <p class="text-sm text-slate-500 leading-relaxed font-normal">
                        Choose your preferred communication method or visit our store location in Kitengela.
                    </p>
                </div>

                <div class="space-y-4">
                    <!-- Email Card -->
                    <div class="flex items-center gap-5 p-5 bg-white rounded-sm border border-slate-200 shadow-sm">
                        <div class="w-12 h-12 rounded-sm bg-orange-50 text-[#f97316] border border-orange-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-0.5">Email Address</p>
                            <p class="text-sm font-semibold text-[#1A1C4B]">{{ $settings->contact_email ?? 'info@freshmarkdrycleaners.co.ke' }}</p>
                        </div>
                    </div>

                    <!-- Phone Card -->
                    <div class="flex items-center gap-5 p-5 bg-white rounded-sm border border-slate-200 shadow-sm">
                        <div class="w-12 h-12 rounded-sm bg-orange-50 text-[#f97316] border border-orange-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-0.5">Phone Number</p>
                            <p class="text-sm font-semibold text-[#1A1C4B]">{{ $settings->contact_phone ?? '+254 700 000 000' }}</p>
                        </div>
                    </div>

                    <!-- Location Card -->
                    <div class="flex items-center gap-5 p-5 bg-white rounded-sm border border-slate-200 shadow-sm">
                        <div class="w-12 h-12 rounded-sm bg-orange-50 text-[#f97316] border border-orange-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-0.5">Store Location</p>
                            <p class="text-sm font-semibold text-[#1A1C4B]">Kitengela Town, Kajiado, Kenya</p>
                        </div>
                    </div>
                </div>

                <!-- Social Media Links -->
                <div>
                    <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Connect on Social Media</h3>
                    <div class="flex items-center gap-3">
                        @if(!empty($settings->social_facebook))
                            <a href="{{ $settings->social_facebook }}" target="_blank" rel="noreferrer" class="w-10 h-10 rounded-sm bg-white border border-slate-200 text-[#1A1C4B] hover:bg-slate-50 flex items-center justify-center transition-colors shadow-sm">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd" /></svg>
                            </a>
                        @endif
                        @if(!empty($settings->social_instagram))
                            <a href="{{ $settings->social_instagram }}" target="_blank" rel="noreferrer" class="w-10 h-10 rounded-sm bg-white border border-slate-200 text-[#1A1C4B] hover:bg-slate-50 flex items-center justify-center transition-colors shadow-sm">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M12.315 2c2.43 0 2.784.013 3.808.06 1.064.049 1.791.218 2.427.465a4.902 4.902 0 011.772 1.153 4.902 4.902 0 011.153 1.772c.247.636.416 1.363.465 2.427.048 1.067.06 1.407.06 4.123v.08c0 2.643-.012 2.987-.06 4.043-.049 1.064-.218 1.791-.465 2.427a4.902 4.902 0 01-1.153 1.772 4.902 4.902 0 01-1.772 1.153c-.636.247-1.363.416-2.427.465-1.067.048-1.407.06-4.123.06h-.08c-2.643 0-2.987-.012-4.043-.06-1.064-.049-1.791-.218-2.427-.465a4.902 4.902 0 01-1.772-1.153 4.902 4.902 0 01-1.153-1.772c-.247-.636-.416-1.363-.465-2.427-.047-1.024-.06-1.379-.06-3.808v-.63c0-2.43.013-2.784.06-3.808.049-1.064.218-1.791.465-2.427a4.902 4.902 0 011.153-1.772A4.902 4.902 0 015.45 2.525c.636-.247 1.363-.416 2.427-.465C8.901 2.013 9.256 2 11.685 2h.63zm-.081 1.802h-.468c-2.456 0-2.784.011-3.807.058-.975.045-1.504.207-1.857.344-.467.182-.8.398-1.15.748-.35.35-.566.683-.748 1.15-.137.353-.3.882-.344 1.857-.047 1.023-.058 1.351-.058 3.807v.468c0 2.456.011 2.784.058 3.807.045.975.207 1.504.344 1.857.182.466.399.8.748 1.15.35.35.683.566 1.15.748.353.137.882.3 1.857.344 1.054.048 1.37.058 4.041.058h.08c2.597 0 2.917-.01 3.96-.058.976-.045 1.505-.207 1.858-.344.466-.182.8-.398 1.15-.748.35-.35.566-.683.748-1.15.137-.353.3-.882.344-1.857.048-1.055.058-1.37.058-4.041v-.08c0-2.597-.01-2.917-.058-3.96-.045-.976-.207-1.505-.344-1.858a3.097 3.097 0 00-.748-1.15 3.098 3.098 0 00-1.15-.748c-.353-.137-.882-.3-1.857-.344-1.023-.047-1.351-.058-3.807-.058zM12 6.865a5.135 5.135 0 110 10.27 5.135 5.135 0 010-10.27zm0 1.802a3.333 3.333 0 100 6.666 3.333 3.333 0 000-6.666zm5.338-3.205a1.2 1.2 0 110 2.4 1.2 1.2 0 010-2.4z" clip-rule="evenodd" /></svg>
                            </a>
                        @endif
                        @if(!empty($settings->contact_phone))
                            <a href="https://wa.me/{{ preg_replace('/\s+/', '', $settings->contact_phone) }}" target="_blank" rel="noreferrer" class="w-10 h-10 rounded-sm bg-white border border-slate-200 text-[#1A1C4B] hover:bg-slate-50 flex items-center justify-center transition-colors shadow-sm">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" d="M12.031 0C5.385 0 0 5.385 0 12.03c0 2.646.828 5.143 2.378 7.214L.61 24l4.908-1.554A11.956 11.956 0 0012.031 24c6.643 0 12.03-5.384 12.03-12.03C24.06 5.385 18.674 0 12.031 0zm-.016 21.986c-2.228 0-4.417-.585-6.33-1.693l-.454-.266-3.639 1.153.97-3.52-.292-.464A10.027 10.027 0 012.015 12.03c0-5.524 4.493-10.016 10.017-10.016 5.525 0 10.017 4.492 10.017 10.016 0 5.525-4.492 10.017-10.017 10.017zm5.556-7.558c-.305-.153-1.802-.89-2.08-.992-.278-.102-.482-.153-.685.153-.203.306-.788.992-.966 1.196-.178.204-.356.23-.661.077-.305-.153-1.286-.474-2.45-1.513-.907-.81-1.518-1.81-1.696-2.116-.178-.306-.02-.472.133-.624.137-.137.305-.357.457-.535.153-.178.204-.306.305-.51.102-.204.05-.383-.025-.536-.076-.153-.685-1.651-.94-2.261-.247-.594-.497-.514-.685-.523-.178-.009-.381-.009-.585-.009-.204 0-.534.076-.813.383-.28.306-1.068 1.045-1.068 2.548 0 1.503 1.093 2.956 1.246 3.16.153.204 2.158 3.29 5.228 4.615 2.115.912 2.87.973 3.916.822 1.17-.168 3.56-1.454 4.068-2.86.51-1.406.51-2.612.357-2.86-.153-.25-.56-.4-.865-.552z" clip-rule="evenodd" /></svg>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- RIGHT: Contact Form Card -->
            <div class="bg-white p-8 rounded-sm border border-slate-200 shadow-sm">
                <h3 class="text-lg font-semibold text-[#1A1C4B] mb-6">Send Us a Message</h3>
                <form id="contactForm" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Your Name</label>
                            <input 
                                type="text" 
                                name="name"
                                placeholder="John Doe" 
                                required 
                                class="w-full bg-white border border-slate-200 rounded-sm px-4 py-3 text-sm focus:ring-1 focus:ring-[#f97316] focus:border-[#f97316] outline-none transition-all font-medium text-slate-800 placeholder:text-slate-400"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Your Email</label>
                            <input 
                                type="email" 
                                name="email"
                                placeholder="john@example.com" 
                                required 
                                class="w-full bg-white border border-slate-200 rounded-sm px-4 py-3 text-sm focus:ring-1 focus:ring-[#f97316] focus:border-[#f97316] outline-none transition-all font-medium text-slate-800 placeholder:text-slate-400"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Subject</label>
                            <input 
                                type="text" 
                                name="subject"
                                placeholder="Inquiry about..." 
                                required 
                                class="w-full bg-white border border-slate-200 rounded-sm px-4 py-3 text-sm focus:ring-1 focus:ring-[#f97316] focus:border-[#f97316] outline-none transition-all font-medium text-slate-800 placeholder:text-slate-400"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Phone Number</label>
                            <input 
                                type="tel" 
                                name="phone"
                                placeholder="+254 700 000 000" 
                                required 
                                class="w-full bg-white border border-slate-200 rounded-sm px-4 py-3 text-sm focus:ring-1 focus:ring-[#f97316] focus:border-[#f97316] outline-none transition-all font-medium text-slate-800 placeholder:text-slate-400"
                            />
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Message</label>
                        <textarea 
                            name="message"
                            placeholder="Write your message here..." 
                            required 
                            rows="5"
                            class="w-full bg-white border border-slate-200 rounded-sm px-4 py-3 text-sm focus:ring-1 focus:ring-[#f97316] focus:border-[#f97316] outline-none transition-all font-medium text-slate-800 placeholder:text-slate-400 resize-none"
                        ></textarea>
                    </div>
                    
                    <button 
                        type="submit" 
                        id="submitBtn"
                        class="w-full bg-[#f97316] hover:bg-[#ea580c] text-white font-semibold py-3.5 rounded-sm transition-colors shadow-sm disabled:opacity-50 text-sm flex items-center justify-center gap-2 mt-2"
                    >
                        <svg id="spinner" class="hidden animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span id="btnText">Submit Message</span>
                    </button>
                </form>
            </div>

        </div>
    </section>

    <!-- =========================================
         3. MAP SECTION
    ========================================= -->
    <section class="w-full h-[450px] bg-white border-t border-slate-200">
        <iframe 
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d127622.75971485906!2d36.87979641777218!3d-1.5036980590824795!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x182f768007a0dc23%3A0xc39bc6b3c9fc13c3!2sKitengela!5e0!3m2!1sen!2ske!4v1716900000000!5m2!1sen!2ske" 
            width="100%" 
            height="100%" 
            style="border: 0;" 
            allowfullscreen="" 
            loading="lazy" 
            referrerpolicy="no-referrer-when-downgrade"
            title="Kitengela Location Map"
        ></iframe>
    </section>
    
</div>

<!-- Form Submission Logic -->
<script>
    document.getElementById('contactForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const submitBtn = document.getElementById('submitBtn');
        const spinner = document.getElementById('spinner');
        const btnText = document.getElementById('btnText');

        submitBtn.disabled = true;
        spinner.classList.remove('hidden');
        btnText.textContent = 'Sending Message...';

        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());

        try {
            const response = await fetch('/contact-messages', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': data._token
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Failed to send message.');
            }

            alert('Message sent successfully! Our team will get back to you shortly.');
            this.reset();
        } catch (err) {
            console.error(err);
            alert(err.message || 'Failed to send message. Please try again.');
        } finally {
            submitBtn.disabled = false;
            spinner.classList.add('hidden');
            btnText.textContent = 'Submit Message';
        }
    });
</script>

</x-layouts.app>