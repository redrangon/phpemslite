<template>
	<div class="scBlock scTable">
		<div v-if="block.caption" class="scTableCap">{{ block.caption }}</div>
		<div class="scTableWrap">
			<table>
				<thead>
					<tr>
						<th v-for="(h, i) in block.headers" :key="i">{{ h }}</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="(row, ri) in block.rows" :key="ri">
						<td v-for="(cell, ci) in row" :key="ci">{{ cell }}</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
</template>

<script>
export default {
	name: 'TableBlock',
	props: {
		block: { type: Object, required: true },
	},
};
</script>

<style>
.scTableCap {
	font-size: 13px;
	color: var(--sc-text-weak);
	margin-bottom: 6px;
}
.scTableWrap { overflow-x: auto; }
.scTable table {
	border-collapse: collapse;
	width: 100%;
	font-size: 14px;
}
.scTable th,
.scTable td {
	border: 1px solid var(--sc-border);
	padding: 8px 12px;
	text-align: left;
	vertical-align: top;
}
.scTable th {
	background: var(--sc-bg-soft);
	font-weight: 600;
	white-space: nowrap;
}
</style>