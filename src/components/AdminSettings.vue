<!--
SPDX-FileCopyrightText: 2022 Carl Schwan <carl@carlschwan.eu>
SPDX-Licence-Identifier: AGPL-3.0-or-later
-->

<template>
	<NcSettingsSection
		:name="t('news', 'News')"
		class="news-settings"
		docUrl="https://nextcloud.github.io/news/admin/">
		<div class="field">
			<NcNoteCard v-if="lastLogoPurge === 0" type="warning">
				{{ t('news', 'Logo purge has never been run.') }}
			</NcNoteCard>

			<NcNoteCard v-else-if="oldLastLogoPurge" type="error">
				{{ t('news', 'Last logo purge ran {relativeLastLogoPurge}. Something is wrong.', { relativeLastLogoPurge }) }}
			</NcNoteCard>

			<NcNoteCard v-else type="success">
				{{ t('news', 'Last logo purge job ran {relativeLastLogoPurge}.', { relativeLastLogoPurge }) }}
			</NcNoteCard>
		</div>

		<div class="field">
			<NcNoteCard v-if="lastCron === 0" type="warning">
				{{ t('news', 'No job execution data available. The cron job may not be running properly.') }}
			</NcNoteCard>

			<NcNoteCard v-else-if="oldExecution" type="error">
				{{ t('news', 'Last job execution ran {relativeTime}. Something is wrong.', { relativeTime }) }}
			</NcNoteCard>

			<NcNoteCard v-else type="success">
				{{ t('news', 'Last job ran {relativeTime}.', { relativeTime }) }}
			</NcNoteCard>
		</div>
		<div class="field">
			<NcCheckboxRadioSwitch
				v-model:modelValue="useCronUpdates"
				type="switch"
				@update:modelValue="update('useCronUpdates', useCronUpdates)">
				{{ t("news", "Use system cron for updates") }}
			</NcCheckboxRadioSwitch>
		</div>
		<p class="settings-hint">
			{{ t("news", "Disable this if you use a custom updater.") }}
		</p>

		<div class="field">
			<NcTextField
				v-model:modelValue="autoPurgeCount"
				:label="t('news', 'Maximum read count per feed')"
				:labelVisible="true"
				@update:modelValue="update('autoPurgeCount', autoPurgeCount)" />
		</div>
		<p class="settings-hint">
			{{ t("news", "Defines the maximum amount of articles that can be read per feed which will not be deleted by the cleanup job; if old articles reappear after being read, increase this value; negative values such as -1 will turn this feature off.") }}
		</p>

		<div class="field">
			<NcCheckboxRadioSwitch
				v-model:modelValue="purgeUnread"
				type="switch"
				@update:modelValue="update('purgeUnread', purgeUnread)">
				{{ t("news", "Delete unread articles automatically") }}
			</NcCheckboxRadioSwitch>
		</div>
		<p class="settings-hint">
			{{ t("news", "Enable this if you also want to delete unread articles.") }}
		</p>

		<div class="field">
			<NcTextField
				v-model:modelValue="maxRedirects"
				:label="t('news', 'Maximum redirects')"
				:labelVisible="true"
				@update:modelValue="update('maxRedirects', maxRedirects)" />
		</div>
		<p class="settings-hint">
			{{ t("news", "How many redirects the feed fetcher should follow.") }}
		</p>

		<div class="field">
			<NcTextField
				v-model:modelValue="feedFetcherTimeout"
				:label="t('news', 'Feed fetcher timeout')"
				:labelVisible="true"
				@update:modelValue="update('feedFetcherTimeout', feedFetcherTimeout)" />
		</div>
		<p class="settings-hint">
			{{ t("news", "Maximum number of seconds to wait for an RSS or Atom feed to load; if it takes longer the update will be aborted.") }}
		</p>

		<div class="field">
			<NcTextField
				v-model:modelValue="exploreUrl"
				:label="t('news', 'Explore Service URL')"
				:labelVisible="true"
				@update:modelValue="update('exploreUrl', exploreUrl)" />
		</div>
		<p class="settings-hint">
			{{ t("news", "If provided, the URL of this service will be queried to display the feeds in the explore feed section. To fall back to the built in explore service, leave this input empty.") }}
		</p>

		<div class="field">
			<NcTextField
				v-model:modelValue="updateInterval"
				:label="t('news', 'Update interval')"
				:labelVisible="true"
				@update:modelValue="update('updateInterval', updateInterval)" />
		</div>
		<p class="settings-hint">
			{{ t("news", "Interval in seconds in which the feeds will be updated.") }}
		</p>

		<div class="field">
			<NcCheckboxRadioSwitch
				v-model:modelValue="useNextUpdateTime"
				type="switch"
				@update:modelValue="update('useNextUpdateTime', useNextUpdateTime)">
				{{ t("news", "Use next update time for feed updates") }}
			</NcCheckboxRadioSwitch>
		</div>
		<p class="settings-hint">
			{{ t("news", "Enable this to use the calculated next update time for feed updates. Disable to update feeds based solely on the update interval.") }}
		</p>

		<div class="field self-update-field">
			<h3>{{ t('news', 'News self-update') }}</h3>
			<p>{{ t('news', 'Installed version: {version}', { version: selfUpdate.installed }) }}</p>
			<NcNoteCard v-if="selfUpdate.error" type="error">
				{{ selfUpdate.error }}
			</NcNoteCard>
			<NcNoteCard v-else-if="selfUpdate.available" type="warning">
				{{ t('news', 'Update available: {version}', { version: selfUpdate.latest }) }}
			</NcNoteCard>
			<NcNoteCard v-else-if="selfUpdate.latest" type="success">
				{{ t('news', 'Up to date') }}
			</NcNoteCard>
			<div class="self-update-actions">
				<NcButton
					v-if="selfUpdate.available"
					variant="primary"
					:disabled="updatingSelf"
					@click="updateSelf">
					{{ t('news', 'Update News') }}
				</NcButton>
				<NcButton :disabled="checkingSelfUpdate || updatingSelf" @click="refreshSelfUpdate(true)">
					{{ t('news', 'Check for updates') }}
				</NcButton>
			</div>
			<div class="field">
				<NcCheckboxRadioSwitch
					:modelValue="autoUpdate"
					type="switch"
					@update:modelValue="setAutoUpdate">
					{{ t('news', 'Install new releases automatically (checked daily by the background job)') }}
				</NcCheckboxRadioSwitch>
			</div>
			<p class="settings-hint">
				{{ t('news', 'Without a token GitHub allows 60 release lookups per hour from this server. A token with no scopes raises that to 5000.') }}
			</p>
			<div class="self-update-token">
				<NcTextField
					v-model:modelValue="githubToken"
					type="password"
					:label="t('news', 'GitHub token (optional)')"
					:labelVisible="true"
					:placeholder="githubTokenSet ? t('news', 'A token is set') : 'github_pat_…'" />
				<NcButton @click="saveGithubToken">{{ t('news', 'Save') }}</NcButton>
				<NcButton v-if="githubTokenSet" @click="clearGithubToken">{{ t('news', 'Clear') }}</NcButton>
			</div>
		</div>
	</NcSettingsSection>
</template>

<script>
import axios from '@nextcloud/axios'
import { showError, showSuccess } from '@nextcloud/dialogs'
import { loadState } from '@nextcloud/initial-state'
import { confirmPassword } from '@nextcloud/password-confirmation'
import { generateOcsUrl, generateUrl } from '@nextcloud/router'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import { formatDateRelative } from '../utils/dateUtils.ts'

/**
 * Debounce helper for method
 * TODO: Should we remove this and use library?
 *
 * @param {(...args: unknown[]) => void} func - The callback function
 * @param {number} wait - Time to wait in milliseconds
 */
function debounce(func, wait) {
	let timeout

	return function executedFunction(...args) {
		clearTimeout(timeout)
		timeout = setTimeout(() => {
			func.apply(this, args)
		}, wait)
	}
}

const successMessage = debounce(() => showSuccess(t('news', 'Successfully updated news configuration')), 500)
const lastCron = loadState('news', 'lastCron')
const lastLogoPurge = loadState('news', 'lastLogoPurge')

export default {
	name: 'AdminSettings',
	components: {
		NcButton,
		NcCheckboxRadioSwitch,
		NcSettingsSection,
		NcTextField,
		NcNoteCard,
	},

	data() {
		return {
			useCronUpdates: loadState('news', 'useCronUpdates') === '1',
			autoPurgeCount: loadState('news', 'autoPurgeCount'),
			purgeUnread: loadState('news', 'purgeUnread') === '1',
			maxRedirects: loadState('news', 'maxRedirects'),
			feedFetcherTimeout: loadState('news', 'feedFetcherTimeout'),
			exploreUrl: loadState('news', 'exploreUrl'),
			updateInterval: loadState('news', 'updateInterval'),
			useNextUpdateTime: loadState('news', 'useNextUpdateTime') === '1',
			relativeTime: formatDateRelative(lastCron),
			lastCron,
			relativeLastLogoPurge: formatDateRelative(lastLogoPurge),
			lastLogoPurge,
			selfUpdate: { installed: '', latest: null, available: false, error: null },
			autoUpdate: false,
			githubTokenSet: false,
			githubToken: '',
			checkingSelfUpdate: false,
			updatingSelf: false,
		}
	},

	computed: {
		oldExecution() {
			return Date.now() / 1000 - this.lastCron > (parseInt(this.updateInterval) * 2) + 900
		},

		oldLastLogoPurge() {
			return Date.now() / 1000 - this.lastLogoPurge > 604800
		},
	},

	mounted() {
		this.refreshSelfUpdate(false)
	},

	methods: {
		async refreshSelfUpdate(check = false) {
			this.checkingSelfUpdate = true
			try {
				const { data } = await axios.get(generateUrl('/apps/news/admin/self-update/status'), {
					params: { check },
				})
				this.selfUpdate = data.self
				this.autoUpdate = data.settings.autoUpdate
				this.githubTokenSet = data.settings.githubToken
			} catch (e) {
				this.selfUpdate = { installed: '', latest: null, available: false, error: e.response?.data?.error ?? e.message }
			} finally {
				this.checkingSelfUpdate = false
			}
		},

		async updateSelf() {
			this.updatingSelf = true
			try {
				const { data } = await axios.post(generateUrl('/apps/news/admin/self-update'))
				showSuccess(data.updated
					? t('news', 'News updated to {version}', { version: data.to })
					: t('news', 'News is already up to date'))
				await this.refreshSelfUpdate(true)
			} catch (e) {
				showError(e.response?.data?.error ?? e.message ?? t('news', 'Update failed'))
			} finally {
				this.updatingSelf = false
			}
		},

		async saveSelfUpdateSettings(patch) {
			try {
				const { data } = await axios.post(generateUrl('/apps/news/admin/self-update/settings'), patch)
				this.autoUpdate = data.autoUpdate
				this.githubTokenSet = data.githubToken
				showSuccess(t('news', 'Saved'))
			} catch (e) {
				showError(e.response?.data?.error ?? e.message ?? t('news', 'Could not save the settings'))
			}
		},

		setAutoUpdate(value) {
			this.autoUpdate = value
			this.saveSelfUpdateSettings({ autoUpdate: value })
		},

		saveGithubToken() {
			const token = this.githubToken
			this.githubToken = ''
			this.saveSelfUpdateSettings({ githubToken: token })
		},

		clearGithubToken() {
			this.githubToken = ''
			this.saveSelfUpdateSettings({ githubToken: '' })
		},

		async update(key, value) {
			await confirmPassword()
			const url = generateOcsUrl(
				'/apps/provisioning_api/api/v1/config/apps/{appId}/{key}',
				{
					appId: 'news',
					key,
				},
			)
			if (key === 'useCronUpdates' || key === 'purgeUnread' || key === 'useNextUpdateTime') {
				value = value ? '1' : '0'
			}
			try {
				const { data } = await axios.post(url, {
					value,
				})
				this.handleResponse({
					status: data.ocs?.meta?.status,
				})
			} catch (e) {
				this.handleResponse({
					errorMessage: t('news', 'Unable to update news config'),
					error: e,
				})
			}
		},

		handleResponse({ status, errorMessage, error }) {
			if (status !== 'ok') {
				showError(errorMessage)
				console.error(errorMessage, error)
			} else {
				successMessage()
			}
		},
	},
}
</script>

<style lang="scss" scoped>
.news-settings {
	p {
		max-width: 700px;
		margin-top: 0.25rem;
		margin-bottom: 1rem;
	}

	.input-field {
		max-width: 350px;
	}

	.self-update-field {
		margin-top: 2rem;
	}

	.self-update-actions,
	.self-update-token {
		display: flex;
		align-items: center;
		gap: 0.5rem;
		margin: 0.75rem 0;
	}
}
</style>
