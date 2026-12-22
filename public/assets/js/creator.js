(function () {
    'use strict';

    const form = document.getElementById('creator-form');
    if (!form) return;

    const csrfToken = form.getAttribute('data-csrf') || '';
    const maxPhotos = parseInt(form.getAttribute('data-max-photos') || '15', 10);
    const submitUrl = form.getAttribute('data-submit-url') || '/api/gifts';
    const isEdit = form.getAttribute('data-is-edit') === '1';

    const panels = Array.from(document.querySelectorAll('.step-panel'));
    const progressBtns = Array.from(document.querySelectorAll('#wizard-progress button'));
    const prevBtn = document.getElementById('prev-step-btn');
    const nextBtn = document.getElementById('next-step-btn');
    const publishBtn = document.getElementById('publish-btn');
    const errorBox = document.getElementById('wizard-error');

    const partnerAInput = document.getElementById('partner_a');
    const partnerBInput = document.getElementById('partner_b');
    const titleInput = document.getElementById('title');
    const startDateInput = document.getElementById('start_date');
    const cityInput = document.getElementById('city');
    const themeInput = document.getElementById('theme');
    const musicUrlInput = document.getElementById('music_url');
    const musicTitleInput = document.getElementById('music_title');
    const musicStatus = document.getElementById('music-status');
    const letterInput = document.getElementById('letter');

    const photoInput = document.getElementById('photo-input');
    const photoList = document.getElementById('photo-list');
    const uploadStatus = document.getElementById('upload-status');

    const quizList = document.getElementById('quiz-list');
    const addQuizBtn = document.getElementById('add-quiz-btn');

    // Preview elements
    const previewNames = document.getElementById('preview-names');
    const previewTitle = document.getElementById('preview-title');
    const previewDate = document.getElementById('preview-date');
    const previewPhoto = document.getElementById('preview-photo');
    const previewMusic = document.getElementById('preview-music');
    const previewMusicText = document.getElementById('preview-music-text');
    const previewOverlay = document.getElementById('preview-overlay');

    let currentStep = 0;
    const uploadedPhotos = Array.isArray(window.__INITIAL_PHOTOS__)
        ? window.__INITIAL_PHOTOS__.map((p) => ({
            file_url: p.file_url || '',
            caption: p.caption || '',
            moment_date: p.moment_date || '',
        }))
        : [];
    const quizItems = Array.isArray(window.__INITIAL_QUIZ__)
        ? window.__INITIAL_QUIZ__.map((q) => ({
            question: q.question || '',
            options: Array.isArray(q.options) ? q.options.slice(0, 3) : ['', '', ''],
            answer: typeof q.answer === 'number' ? q.answer : 0,
        }))
        : [];

    const THEME_OVERLAYS = {
        vinho: 'linear-gradient(180deg, rgba(42,12,20,0.2) 0%, rgba(42,12,20,0.88) 100%)',
        noite: 'linear-gradient(180deg, rgba(12,20,38,0.2) 0%, rgba(12,20,38,0.88) 100%)',
        vintage: 'linear-gradient(180deg, rgba(43,33,24,0.2) 0%, rgba(43,33,24,0.88) 100%)',
        botanico: 'linear-gradient(180deg, rgba(18,37,29,0.2) 0%, rgba(18,37,29,0.88) 100%)',
    };

    function showError(msg) {
        if (!errorBox) return;
        if (!msg) {
            errorBox.hidden = true;
            errorBox.textContent = '';
            return;
        }
        errorBox.hidden = false;
        errorBox.textContent = msg;
        errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function updatePreview() {
        const a = partnerAInput.value.trim() || 'Seu nome';
        const b = partnerBInput.value.trim() || 'Seu amor';
        previewNames.textContent = `${a} & ${b}`;
        previewTitle.textContent = titleInput.value.trim() || 'Nossa História';

        if (startDateInput.value) {
            const d = new Date(startDateInput.value);
            if (!isNaN(d.getTime())) {
                previewDate.textContent = 'Desde ' + new Intl.DateTimeFormat('pt-BR', {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric',
                }).format(d);
            }
        }

        const mTitle = musicTitleInput.value.trim();
        if (mTitle) {
            previewMusic.hidden = false;
            previewMusicText.textContent = mTitle;
        } else {
            previewMusic.hidden = true;
        }

        const theme = themeInput.value || 'vinho';
        previewOverlay.style.background = THEME_OVERLAYS[theme] || THEME_OVERLAYS.vinho;

        if (uploadedPhotos.length > 0) {
            previewPhoto.src = uploadedPhotos[0].file_url;
        }
    }

    function goToStep(step) {
        currentStep = Math.max(0, Math.min(panels.length - 1, step));
        showError('');

        panels.forEach((p, idx) => p.classList.toggle('is-active', idx === currentStep));
        progressBtns.forEach((b, idx) => {
            b.classList.toggle('is-active', idx === currentStep);
            b.classList.toggle('is-done', idx < currentStep);
        });

        prevBtn.hidden = currentStep === 0;
        const isLast = currentStep === panels.length - 1;
        nextBtn.hidden = isLast;
        publishBtn.hidden = !isLast;
    }

    // Bind live preview inputs
    [partnerAInput, partnerBInput, titleInput, startDateInput, musicTitleInput].forEach((el) => {
        el.addEventListener('input', updatePreview);
    });

    // YouTube link feedback
    musicUrlInput.addEventListener('input', () => {
        const val = musicUrlInput.value.trim();
        if (!val) {
            musicStatus.textContent = 'Aceita links youtube.com/watch, youtu.be ou Shorts.';
            return;
        }
        const match = val.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
        if (match) {
            musicStatus.textContent = '✓ Link do YouTube reconhecido! Vídeo pronto para tocar.';
        } else {
            musicStatus.textContent = 'Não reconhecemos um link válido do YouTube ainda.';
        }
    });

    const formatInput = document.getElementById('format');
    const storiesExtrasPanel = document.getElementById('stories-extras-panel');
    const albumExtrasPanel = document.getElementById('album-extras-panel');
    const albumReasonsInput = document.getElementById('album_reasons');
    const openWhenList = document.getElementById('open-when-list');
    const addOpenWhenBtn = document.getElementById('add-open-when-btn');
    const proposalEnabledInput = document.getElementById('proposal_enabled');
    const proposalQuestionInput = document.getElementById('proposal_question');
    const proposalYesInput = document.getElementById('proposal_yes');
    const previewFormatCaption = document.getElementById('preview-format-caption');

    const initialAlbum = (window.__INITIAL_ALBUM__ && typeof window.__INITIAL_ALBUM__ === 'object') ? window.__INITIAL_ALBUM__ : {};
    const openWhenItems = Array.isArray(initialAlbum.open_when)
        ? initialAlbum.open_when.map((x) => ({ label: x.label || '', message: x.message || '' }))
        : [];

    if (albumReasonsInput && Array.isArray(initialAlbum.reasons) && initialAlbum.reasons.length > 0) {
        albumReasonsInput.value = initialAlbum.reasons.join('\n');
    }
    if (initialAlbum.proposal && typeof initialAlbum.proposal === 'object') {
        if (proposalEnabledInput) proposalEnabledInput.checked = Boolean(initialAlbum.proposal.enabled);
        if (proposalQuestionInput && initialAlbum.proposal.question) proposalQuestionInput.value = initialAlbum.proposal.question;
        if (proposalYesInput && initialAlbum.proposal.yes_message) proposalYesInput.value = initialAlbum.proposal.yes_message;
    }

    function syncFormatUI() {
        const fmt = formatInput ? formatInput.value : 'retrospectiva';
        if (storiesExtrasPanel) storiesExtrasPanel.hidden = fmt === 'album';
        if (albumExtrasPanel) albumExtrasPanel.hidden = fmt !== 'album';
        if (previewFormatCaption) {
            previewFormatCaption.textContent = fmt === 'album'
                ? 'Prévia ao vivo · Álbum Interativo (Livro 3D)'
                : 'Prévia ao vivo · Retrospectiva em Stories';
        }
    }

    document.querySelectorAll('#format-picker .format-option').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#format-picker .format-option').forEach((b) => b.classList.remove('is-selected'));
            btn.classList.add('is-selected');
            if (formatInput) formatInput.value = btn.getAttribute('data-format') || 'retrospectiva';
            syncFormatUI();
        });
    });

    function renderOpenWhen() {
        if (!openWhenList) return;
        openWhenList.innerHTML = '';
        openWhenItems.forEach((item, idx) => {
            const card = document.createElement('div');
            card.className = 'quiz-card';
            card.innerHTML = `
                <div class="quiz-header">
                    <strong>Carta ${idx + 1}</strong>
                    <button type="button" class="btn btn-ghost btn-sm" data-rm-ow="${idx}">Remover</button>
                </div>
                <div class="field">
                    <input type="text" class="input" placeholder="Ex: Quando estiver com saudade" value="${escapeAttr(item.label)}" data-ow-lbl="${idx}">
                </div>
                <div class="field" style="margin-bottom:0;">
                    <textarea class="textarea" style="min-height:78px;" placeholder="Mensagem guardada dentro do envelope..." data-ow-msg="${idx}">${escapeAttr(item.message)}</textarea>
                </div>
            `;
            card.querySelector(`[data-rm-ow="${idx}"]`).addEventListener('click', () => {
                openWhenItems.splice(idx, 1);
                renderOpenWhen();
            });
            card.querySelector(`[data-ow-lbl="${idx}"]`).addEventListener('input', (e) => {
                openWhenItems[idx].label = e.target.value;
            });
            card.querySelector(`[data-ow-msg="${idx}"]`).addEventListener('input', (e) => {
                openWhenItems[idx].message = e.target.value;
            });
            openWhenList.appendChild(card);
        });
        if (addOpenWhenBtn) addOpenWhenBtn.hidden = openWhenItems.length >= 5;
    }

    if (addOpenWhenBtn) {
        addOpenWhenBtn.addEventListener('click', () => {
            if (openWhenItems.length >= 5) return;
            openWhenItems.push({ label: '', message: '' });
            renderOpenWhen();
        });
    }

    // Theme picker
    document.querySelectorAll('#theme-picker .theme-option').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#theme-picker .theme-option').forEach((b) => b.classList.remove('is-selected'));
            btn.classList.add('is-selected');
            themeInput.value = btn.getAttribute('data-theme') || 'vinho';
            updatePreview();
        });
    });

    // Step navigation
    progressBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            goToStep(parseInt(btn.getAttribute('data-step') || '0', 10));
        });
    });

    prevBtn.addEventListener('click', () => goToStep(currentStep - 1));
    nextBtn.addEventListener('click', () => {
        if (currentStep === 0) {
            if (!partnerAInput.value.trim() || !partnerBInput.value.trim()) {
                showError('Preencha os dois nomes para continuar.');
                return;
            }
            if (!startDateInput.value) {
                showError('Informe a data em que tudo começou.');
                return;
            }
        }
        goToStep(currentStep + 1);
    });

    /**
     * Compresses an image File in the browser using Canvas -> WebP (max 1200px, quality 0.80).
     * Automatically strips EXIF metadata and saves ~90% storage.
     */
    function compressImageToWebP(file) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            const url = URL.createObjectURL(file);

            img.onload = () => {
                URL.revokeObjectURL(url);
                const maxDim = 1200;
                let w = img.naturalWidth;
                let h = img.naturalHeight;

                if (w > maxDim || h > maxDim) {
                    if (w >= h) {
                        h = Math.round((h * maxDim) / w);
                        w = maxDim;
                    } else {
                        w = Math.round((w * maxDim) / h);
                        h = maxDim;
                    }
                }

                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, w, h);

                canvas.toBlob(
                    (blob) => {
                        if (blob) {
                            resolve(blob);
                        } else {
                            // Fallback to JPEG
                            canvas.toBlob(
                                (jpgBlob) => (jpgBlob ? resolve(jpgBlob) : reject(new Error('Falha ao comprimir imagem.'))),
                                'image/jpeg',
                                0.82
                            );
                        }
                    },
                    'image/webp',
                    0.8
                );
            };

            img.onerror = () => {
                URL.revokeObjectURL(url);
                reject(new Error('Arquivo de imagem inválido.'));
            };

            img.src = url;
        });
    }

    function renderPhotos() {
        photoList.innerHTML = '';
        uploadedPhotos.forEach((photo, idx) => {
            const row = document.createElement('div');
            row.className = 'photo-row';
            row.innerHTML = `
                <img src="${photo.file_url}" alt="Foto ${idx + 1}" class="photo-thumb">
                <div class="photo-fields">
                    <input type="text" class="input" placeholder="Legenda desse momento..." value="${escapeAttr(photo.caption)}" data-field="caption">
                    <input type="text" class="input" placeholder="Data (ex: Julho de 2024)" value="${escapeAttr(photo.moment_date)}" data-field="moment_date">
                </div>
                <button type="button" class="btn btn-ghost btn-sm" aria-label="Remover foto">✕</button>
            `;

            row.querySelector('[data-field="caption"]').addEventListener('input', (e) => {
                uploadedPhotos[idx].caption = e.target.value;
            });
            row.querySelector('[data-field="moment_date"]').addEventListener('input', (e) => {
                uploadedPhotos[idx].moment_date = e.target.value;
            });
            row.querySelector('button').addEventListener('click', () => {
                uploadedPhotos.splice(idx, 1);
                renderPhotos();
                updatePreview();
            });

            photoList.appendChild(row);
        });
    }

    function escapeAttr(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    photoInput.addEventListener('change', async () => {
        const files = Array.from(photoInput.files || []);
        if (files.length === 0) return;

        const remaining = maxPhotos - uploadedPhotos.length;
        const toProcess = files.slice(0, Math.max(0, remaining));
        if (toProcess.length === 0) {
            showError(`Limite máximo de ${maxPhotos} fotos por retrospectiva atingido.`);
            return;
        }

        showError('');
        uploadStatus.textContent = `Otimizando e enviando ${toProcess.length} foto(s)...`;

        for (const file of toProcess) {
            try {
                const compressed = await compressImageToWebP(file);
                const ext = compressed.type === 'image/webp' ? 'webp' : 'jpg';
                const fd = new FormData();
                fd.append('photo', compressed, `foto.${ext}`);

                const res = await fetch('/api/upload', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken },
                    body: fd,
                });

                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.error || 'Erro ao enviar foto.');
                }

                uploadedPhotos.push({
                    file_url: data.url,
                    caption: '',
                    moment_date: '',
                });
                renderPhotos();
                updatePreview();
            } catch (err) {
                showError(err.message || 'Erro ao processar uma das fotos.');
            }
        }

        uploadStatus.textContent = `${uploadedPhotos.length} de ${maxPhotos} fotos adicionadas (otimizadas em WebP).`;
        photoInput.value = '';
    });

    // Quiz builder
    function renderQuiz() {
        quizList.innerHTML = '';
        quizItems.forEach((item, qIdx) => {
            const card = document.createElement('div');
            card.className = 'quiz-card';
            card.innerHTML = `
                <div class="quiz-header">
                    <strong>Pergunta ${qIdx + 1}</strong>
                    <button type="button" class="btn btn-ghost btn-sm" data-remove-quiz="${qIdx}">Remover</button>
                </div>
                <div class="field">
                    <input type="text" class="input" placeholder="Ex: Onde foi nosso primeiro beijo?" value="${escapeAttr(item.question)}" data-q-text="${qIdx}">
                </div>
                ${item.options.map((opt, oIdx) => `
                    <div class="quiz-option-row">
                        <input type="radio" name="quiz_ans_${qIdx}" value="${oIdx}" ${item.answer === oIdx ? 'checked' : ''} title="Marcar como resposta certa">
                        <input type="text" class="input" placeholder="Opção ${oIdx + 1}" value="${escapeAttr(opt)}" data-q-opt="${qIdx}-${oIdx}">
                    </div>
                `).join('')}
                <p class="field-hint">Marque a bolinha da resposta correta.</p>
            `;

            card.querySelector(`[data-remove-quiz="${qIdx}"]`).addEventListener('click', () => {
                quizItems.splice(qIdx, 1);
                renderQuiz();
            });
            card.querySelector(`[data-q-text="${qIdx}"]`).addEventListener('input', (e) => {
                quizItems[qIdx].question = e.target.value;
            });
            card.querySelectorAll(`input[name="quiz_ans_${qIdx}"]`).forEach((radio) => {
                radio.addEventListener('change', (e) => {
                    quizItems[qIdx].answer = parseInt(e.target.value, 10);
                });
            });
            item.options.forEach((_, oIdx) => {
                card.querySelector(`[data-q-opt="${qIdx}-${oIdx}"]`).addEventListener('input', (e) => {
                    quizItems[qIdx].options[oIdx] = e.target.value;
                });
            });

            quizList.appendChild(card);
        });

        addQuizBtn.hidden = quizItems.length >= 3;
    }

    addQuizBtn.addEventListener('click', () => {
        if (quizItems.length >= 3) return;
        quizItems.push({ question: '', options: ['', '', ''], answer: 0 });
        renderQuiz();
    });

    // Submit & publish
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        showError('');

        if (!partnerAInput.value.trim() || !partnerBInput.value.trim()) {
            goToStep(0);
            showError('Informe os nomes do casal antes de publicar.');
            return;
        }

        publishBtn.disabled = true;
        publishBtn.textContent = isEdit ? 'Salvando...' : 'Publicando...';

        try {
            const turnstileEl = form.querySelector('input[name="cf-turnstile-response"]');
            const reasonsLines = albumReasonsInput
                ? albumReasonsInput.value.split(/\r?\n/).map((s) => s.trim()).filter(Boolean)
                : [];
            const payload = {
                format: formatInput ? formatInput.value : 'retrospectiva',
                partner_a: partnerAInput.value.trim(),
                partner_b: partnerBInput.value.trim(),
                title: titleInput.value.trim() || 'Nossa História',
                start_date: startDateInput.value,
                city: cityInput.value.trim() || 'Brasil',
                theme: themeInput.value || 'vinho',
                music_url: musicUrlInput.value.trim(),
                music_title: musicTitleInput.value.trim(),
                letter: letterInput.value.trim(),
                photos: uploadedPhotos,
                quiz: quizItems,
                album: {
                    reasons: reasonsLines,
                    open_when: openWhenItems,
                    proposal: {
                        enabled: proposalEnabledInput ? proposalEnabledInput.checked : false,
                        question: proposalQuestionInput ? proposalQuestionInput.value.trim() : '',
                        yes_message: proposalYesInput ? proposalYesInput.value.trim() : '',
                    },
                },
                turnstile_token: turnstileEl ? turnstileEl.value : '',
            };

            const res = await fetch(submitUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.error || 'Não foi possível salvar sua retrospectiva.');
            }

            window.location.href = data.ready_url;
        } catch (err) {
            showError(err.message || 'Ocorreu um erro ao salvar. Tente novamente.');
            publishBtn.disabled = false;
            publishBtn.textContent = isEdit ? 'Salvar alterações ✦' : 'Publicar grátis ✦';
        }
    });

    syncFormatUI();
    renderPhotos();
    renderQuiz();
    renderOpenWhen();
    updatePreview();
})();
