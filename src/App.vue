<template>
	<NcContent appName="news">
		<div v-if="app.error" id="warning-box">
			<div>
				{{ app.error }}

				<ul v-for="link of app.error.links" :key="link.url">
					<li>
						<a
							:href="link.url"
							target="_blank"
							rel="noreferrer">
							{{ link.text }}
						</a>
					</li>
				</ul>
			</div>
			<div>
				<span style="cursor: pointer;padding: 10px;font-weight: bold;" @click="removeError()">X</span>
			</div>
		</div>
		<div id="news-app" :class="{ 'news-theme-calino': theme === 'calino' }">
			<div id="content-display" :class="{ playing: playingItem }">
				<Sidebar />
				<RouterView />
			</div>
			<div v-if="playingItem" class="podcast">
				<audio
					controls
					autoplay
					:src="playingItem.enclosureLink"
					@play="stopVideo()" />
				<a
					class="button podcast-download"
					:title="t('news', 'Download')"
					:href="playingItem.enclosureLink"
					target="_blank"
					rel="noreferrer">{{ t('news', 'Download') }}</a>
				<button
					class="podcast-close"
					:title="t('news', 'Close')"
					@click="stopPlaying()">
					{{ t('news', 'Close') }}
				</button>
			</div>
		</div>
	</NcContent>
</template>

<script lang="ts">

import { defineComponent } from 'vue'
import { mapState } from 'vuex'
import NcContent from '@nextcloud/vue/components/NcContent'
import Sidebar from './components/Sidebar.vue'
import { ACTIONS, MUTATIONS } from './store/index.ts'

export default defineComponent({
	components: {
		NcContent,
		Sidebar,
	},

	computed: {
		playingItem() {
			return this.$store.state.items.playingItem
		},

		theme() {
			return this.$store.getters.theme
		},

		...mapState(['app']),
	},

	async created() {
		// fetch folders and feeds to build side bar
		await this.$store.dispatch(ACTIONS.FETCH_FOLDERS)
		await this.$store.dispatch(ACTIONS.FETCH_FEEDS)

		this.$store.commit(MUTATIONS.SET_LOADING, { value: false })
	},

	methods: {
		stopPlaying() {
			this.$store.commit(MUTATIONS.SET_PLAYING_ITEM, undefined)
		},

		stopVideo() {
			const videoElements = document.getElementsByTagName('video')
			for (let i = 0; i < videoElements.length; i++) {
				videoElements[i].pause()
			}
		},

		removeError() {
			this.$store.commit(MUTATIONS.SET_ERROR, undefined)
		},
	},
})
</script>

<style>
	#news-app {
		display: flex;
		flex-direction: column;
		width: 100%;
	}

	#news-app.news-theme-calino {
		color-scheme: dark;
		--color-main-background: #1f1e1d;
		--color-main-background-rgb: 31, 30, 29;
		--color-main-background-blur: rgba(31, 30, 29, .9);
		--color-background-hover: #262624;
		--color-background-dark: #2a2927;
		--color-border: #3d3d3a;
		--color-border-dark: #3d3d3a;
		--color-main-text: #d1cfc5;
		--color-text-maxcontrast: #a8a69d;
		--color-primary-element: #1a8fe3;
		--color-primary-element-text: #1f1e1d;
		--color-primary-element-light: #243447;
		--color-primary-element-hover: #2a9df0;
		background-color: #1f1e1d;
		color: #d1cfc5;
	}

	#news-app.news-theme-calino .app-navigation,
	#news-app.news-theme-calino #app-content {
		background-color: #1f1e1d;
		color: #d1cfc5;
	}

	.nav-dragging {
		opacity: .45;
	}

	.nav-drop-before {
		box-shadow: inset 0 2px 0 0 var(--color-primary-element);
	}

	.nav-drop-after {
		box-shadow: inset 0 -2px 0 0 var(--color-primary-element);
	}

	#warning-box {
		position: absolute;
		inset-inline-end: 35px;
		top: 15px;
		z-index: 5000;
		padding: 5px 10px;
		background-color: var(--color-main-background);
		color: var(--color-main-text);
		box-shadow: 0 0 6px 0 var(--color-box-shadow);
		border-radius: var(--border-radius);
		display: flex;
	}

	#warning-box a {
		color: #3a84e4;
		text-decoration: underline;
		font-size: small;
	}

	#content-display {
		display: flex;
		flex-direction: row;
		flex: 1;
		min-height: 0;
	}

	.podcast {
		height: 40px;
		display: flex;
		background-color: #474747;
		width: 100%;
	}

	.podcast audio {
		flex-grow: 1;
		background-color: rgba(0,0,0,0);
		height: 40px;
	}

	.podcast .podcast-download {
		padding: 4px 10px;
		margin: 2px 6px;
	}

	.podcast .podcast-close {
		margin: 2px 6px;
	}
</style>
