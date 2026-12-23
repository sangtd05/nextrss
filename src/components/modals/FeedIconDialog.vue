<!--
  - SPDX-FileCopyrightText: 2026 Nextcloud News
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
<template>
	<NcModal
		size="normal"
		labelId="feed-icon-title"
		:closeOnClickOutside="true"
		@close="$emit('close')">
		<div class="feed-icon-dialog">
			<header>
				<span class="eyebrow">{{ t('news', 'Feed icon') }}</span>
				<h2 id="feed-icon-title">
					{{ feed.title }}
				</h2>
			</header>

			<div class="icon-preview-row">
				<div class="icon-preview">
					<img v-if="preview" :src="preview" :alt="feed.title || ''">
					<RssIcon v-else :size="28" />
				</div>
				<p class="helper">
					{{ t('news', 'Choose an emoji, upload an image, or reset to the automatically detected favicon.') }}
				</p>
			</div>

			<div class="icon-field">
				<NcTextField
					:modelValue="emoji"
					:label="t('news', 'Emoji')"
					placeholder="😀"
					@update:modelValue="onEmojiInput" />
			</div>

			<div class="icon-field">
				<label for="feed-icon-file">{{ t('news', 'Upload image') }}</label>
				<input
					id="feed-icon-file"
					type="file"
					accept="image/png,image/jpeg,image/webp"
					@change="onFileChange">
			</div>

			<footer>
				<NcButton variant="tertiary" :disabled="saving" @click="resetIcon">
					{{ t('news', 'Use automatic icon') }}
				</NcButton>
				<div class="spacer" />
				<NcButton :disabled="saving" @click="$emit('close')">
					{{ t('news', 'Cancel') }}
				</NcButton>
				<NcButton variant="primary" :disabled="saving || !preview" @click="save">
					{{ saving ? t('news', 'Saving') : t('news', 'Save') }}
				</NcButton>
			</footer>
		</div>
	</NcModal>
</template>

<script lang="ts">
import type { Feed } from '../../types/Feed.ts'

import { showError } from '@nextcloud/dialogs'
import { defineComponent } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcModal from '@nextcloud/vue/components/NcModal'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import RssIcon from 'vue-material-design-icons/Rss.vue'
import { ACTIONS } from '../../store/index.ts'

const ICON_SIZE = 64

export default defineComponent({
	name: 'FeedIconDialog',

	components: {
		NcButton,
		NcModal,
		NcTextField,
		RssIcon,
	},

	props: {
		feed: {
			type: Object as () => Feed,
			required: true,
		},
	},

	emits: {
		close: () => true,
		saved: () => true,
	},

	data: () => ({
		emoji: '',
		preview: null as string | null,
		saving: false,
	}),

	methods: {
		emojiToPng(emoji: string) {
			const canvas = document.createElement('canvas')
			canvas.width = ICON_SIZE
			canvas.height = ICON_SIZE
			const ctx = canvas.getContext('2d')
			if (!ctx) {
				return ''
			}
			ctx.textAlign = 'center'
			ctx.textBaseline = 'middle'
			ctx.font = '52px "Apple Color Emoji", "Segoe UI Emoji", "Noto Color Emoji", sans-serif'
			ctx.fillText(emoji, ICON_SIZE / 2, ICON_SIZE / 2 + 2)
			return canvas.toDataURL('image/png')
		},

		onEmojiInput(value: string) {
			this.emoji = value
			const trimmed = value.trim()
			if (trimmed) {
				this.preview = this.emojiToPng(trimmed)
			}
		},

		onFileChange(event: Event) {
			const input = event.target as HTMLInputElement
			const file = input.files?.[0]
			if (!file) {
				return
			}
			const reader = new FileReader()
			reader.onload = () => {
				const img = new Image()
				img.onload = () => {
					const canvas = document.createElement('canvas')
					canvas.width = ICON_SIZE
					canvas.height = ICON_SIZE
					const ctx = canvas.getContext('2d')
					if (!ctx) {
						return
					}
					const scale = Math.min(ICON_SIZE / img.width, ICON_SIZE / img.height)
					const width = Math.max(1, Math.round(img.width * scale))
					const height = Math.max(1, Math.round(img.height * scale))
					ctx.drawImage(
						img,
						Math.round((ICON_SIZE - width) / 2),
						Math.round((ICON_SIZE - height) / 2),
						width,
						height,
					)
					this.emoji = ''
					this.preview = canvas.toDataURL('image/png')
				}
				img.onerror = () => showError(t('news', 'Invalid image'))
				img.src = String(reader.result)
			}
			reader.onerror = () => showError(t('news', 'Unable to read image'))
			reader.readAsDataURL(file)
		},

		async save() {
			if (!this.preview || this.saving) {
				return
			}
			this.saving = true
			try {
				await this.$store.dispatch(ACTIONS.FEED_SET_ICON, { feed: this.feed, icon: this.preview })
				this.$emit('saved', this.feed)
			} catch (e) {
				showError(t('news', 'Unable to save feed icon'))
				console.error('Unable to save feed icon', e)
			} finally {
				this.saving = false
			}
		},

		async resetIcon() {
			if (this.saving) {
				return
			}
			this.saving = true
			try {
				await this.$store.dispatch(ACTIONS.FEED_SET_ICON, { feed: this.feed, icon: null })
				this.$emit('saved', this.feed)
			} catch (e) {
				showError(t('news', 'Unable to reset feed icon'))
				console.error('Unable to reset feed icon', e)
			} finally {
				this.saving = false
			}
		},
	},
})
</script>

<style scoped>
.feed-icon-dialog {
	display: flex;
	flex-direction: column;
	gap: 16px;
	padding: 20px;
}

.feed-icon-dialog header {
	display: flex;
	flex-direction: column;
	gap: 4px;
}

.feed-icon-dialog .eyebrow {
	color: var(--color-text-maxcontrast);
	font-size: 0.8rem;
	text-transform: uppercase;
	letter-spacing: 0.04em;
}

.feed-icon-dialog h2 {
	margin: 0;
}

.icon-preview-row {
	display: flex;
	align-items: center;
	gap: 16px;
}

.icon-preview {
	width: 64px;
	height: 64px;
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius);
	display: flex;
	align-items: center;
	justify-content: center;
	flex-shrink: 0;
	overflow: hidden;
}

.icon-preview img {
	max-width: 48px;
	max-height: 48px;
	object-fit: contain;
}

.helper {
	margin: 0;
	color: var(--color-text-maxcontrast);
}

.icon-field {
	display: flex;
	flex-direction: column;
	gap: 6px;
}

.feed-icon-dialog footer {
	display: flex;
	align-items: center;
	gap: 8px;
}

.feed-icon-dialog footer .spacer {
	flex: 1;
}
</style>
