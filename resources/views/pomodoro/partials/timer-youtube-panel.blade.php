<section class="col-span-12 lg:col-span-4 flex flex-col gap-6">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs flex flex-col items-center text-center">
        <div class="inline-flex p-1 rounded-xl bg-[#F8FAFC] border border-slate-200/80 mb-5">
            <button type="button" @click="switchMode('focus')"
                    :class="sessionType === 'focus' ? 'bg-[#0284C7] text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer">
                Focus
            </button>
            <button type="button" @click="switchMode('short_break')"
                    :class="sessionType === 'short_break' ? 'bg-[#0284C7] text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer">
                Short Break
            </button>
            <button type="button" @click="switchMode('long_break')"
                    :class="sessionType === 'long_break' ? 'bg-[#0284C7] text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer">
                Long Break
            </button>
        </div>

        <x-amo-mascot ::mood="amoMood" size="lg" class="mb-2" />

        <div class="text-6xl font-extrabold tracking-tight text-slate-900 tabular-nums my-2" x-text="formattedTime">
            25:00
        </div>

        <p class="text-xs text-slate-500 mb-6" x-text="statusCaption"></p>

        <div class="flex items-center justify-center gap-3 w-full">
            <button type="button" x-show="!isRunning" @click="startTimer()"
                    class="px-6 py-2.5 rounded-xl bg-[#0284C7] hover:bg-[#0EA5E9] text-white text-sm font-semibold transition cursor-pointer">
                Mulai Sesi
            </button>
            <button type="button" x-show="isRunning" @click="completeTimer()"
                    class="px-5 py-2.5 rounded-xl bg-[#0EA5E9] hover:bg-[#0284C7] text-white text-sm font-semibold transition cursor-pointer">
                Selesaikan
            </button>
            <button type="button" x-show="isRunning" @click="cancelTimer()"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-sm font-semibold transition cursor-pointer">
                Batalkan
            </button>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex flex-col gap-4">
        <div>
            <h2 class="font-semibold text-base text-slate-900">Ambient Soundscape</h2>
            <p class="text-xs text-slate-500">Video atau playlist YouTube untuk menemani fokus</p>
        </div>

        <template x-if="activePlaylist">
            <div class="space-y-2">
                <div class="aspect-video w-full rounded-xl overflow-hidden bg-slate-900 border border-slate-200">
                    <iframe :src="activePlaylist.embed_url"
                            class="w-full h-full"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen></iframe>
                </div>
                <div class="flex items-center justify-between text-xs text-slate-600">
                    <span class="font-semibold truncate" x-text="activePlaylist.title"></span>
                    <span class="px-2 py-0.5 rounded bg-sky-50 text-[#0284C7]" x-text="activePlaylist.embed_type"></span>
                </div>
            </div>
        </template>
        <template x-if="!activePlaylist">
            <div class="aspect-video w-full rounded-xl bg-[#F8FAFC] border border-dashed border-slate-200 flex items-center justify-center text-xs text-slate-400">
                Tambahkan link YouTube lo-fi / ambience di bawah
            </div>
        </template>

        <form method="POST" action="{{ route('playlists.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            @csrf
            <input type="text" name="title" required placeholder="Judul (mis. Rain & Lo-Fi)"
                   class="text-xs rounded-xl border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0EA5E9]">
            <input type="url" name="youtube_url" required placeholder="https://youtu.be/... atau playlist"
                   class="text-xs rounded-xl border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0EA5E9]">
            <button type="submit"
                    class="sm:col-span-2 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-[#0284C7] text-xs font-semibold transition cursor-pointer">
                Simpan ke Daftar Putar
            </button>
        </form>

        @if ($playlists->isNotEmpty())
            <div class="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                @foreach ($playlists as $pl)
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border text-xs transition {{ $pl->id === $initialSelectedPlaylistId ? 'bg-sky-50/70 border-sky-200' : 'bg-[#F8FAFC] border-slate-200/60' }}">
                        <button type="button" @click="selectPlaylist({{ $pl->id }})" class="flex items-center gap-2 flex-1 min-w-0 text-left cursor-pointer">
                            <span class="text-[#0284C7] font-bold">▶</span>
                            <span class="truncate font-medium text-slate-800">{{ $pl->title }}</span>
                        </button>
                        <div class="flex items-center gap-1 shrink-0">
                            <form method="POST" action="{{ route('playlists.favorite', $pl) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-1.5 text-amber-500 cursor-pointer" title="Favorit">
                                    {{ $pl->is_favorite ? '★' : '☆' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('playlists.destroy', $pl) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-1 text-slate-400 hover:text-rose-600 cursor-pointer">✕</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>