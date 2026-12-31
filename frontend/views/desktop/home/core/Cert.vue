<template>
	<div class="pagecontent">
		<el-card shadow="never" class="blockCard">
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="我的证书" name="1">
					<el-row :gutter="20">
						<el-col :xs="6" :sm="6" v-for="(cert, cid) in dataSource" :key="cid">
							<div class="plan-card pointer" @click="showCertImg(cert)">
								<div class="plan-thumb">
									<img :src="cert.cethumb" />
								</div>
								<div class="plan-content">
									<h4 class="plan-title">{{ cert.cetitle }}</h4>
									<div class="plan-status not-passed certDesc">
										<span>到期时间：{{ cert.cemexpirytime }}</span>
									</div>
								</div>
							</div>
						</el-col>
					</el-row>
					<el-empty v-if="!dataSource || dataSource.length === 0" description="暂无证书"></el-empty>
					<div class="pagerBox" v-if="page.total > page.limit">
						<el-pagination
							background
							layout="total, prev, pager, next, sizes, jumper"
							:total="page.total"
							:current-page="page.current"
							:page-size="page.limit"
							:page-sizes="[12, 20, 40, 80]"
							@current-change="pageChange"
							@size-change="sizeChange"
						></el-pagination>
					</div>
				</el-tab-pane>
			</el-tabs>
		</el-card>

		<el-image-viewer v-if="viewerVisible" :url-list="[viewerUrl]" @close="viewerVisible = false"></el-image-viewer>
	</div>
</template>
<script>
import certApi from '@/framework/api/cert.js';
import baseMixin from '@/framework/mixins/baseMixin.js';

export default {
	mixins: [baseMixin],
	data() {
		return {
			dataSource: [],
			tabCurrent: '1',
			viewerVisible: false,
			viewerUrl: '',
			page: {
				current: 1,
				total: 0,
				limit: 9
			}
		};
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await certApi.getMyCertList({
					page: this.page.current,
					limit: this.page.limit
				});
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.dataSource = data.data;
			}, null, null);
		},
		pageChange: function (current) {
			this.page.current = current;
			this.getData();
		},
		sizeChange: function (limit) {
			this.page.limit = limit;
			this.page.current = 1;
			this.getData();
		},
		showCertImg: async function (cert) {
			await this.execute(async () => {
				const data = await certApi.getMyCertImage(cert.cemid);
				if (data && data.image) {
					this.viewerUrl = data.image;
					this.viewerVisible = true;
				}
			}, null, null);
		}
	}
};
</script>
<style scoped>
.blockCard {
	margin-bottom: 12px;
	border-radius: 10px;
}
.certDesc {
	font-size: 13px;
	padding: 6px 10px;
}
.pagerBox {
	display: flex;
	justify-content: center;
	padding: 20px 0 6px;
}
</style>