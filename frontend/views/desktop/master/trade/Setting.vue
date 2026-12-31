<template>
  <el-card shadow="never" class="paySettingCard">
    <template #header>
      <div class="cardHead">
        <span>支付设置</span>
        <el-button :loading="saving" type="primary" @click="save">保存设置</el-button>
      </div>
    </template>

    <el-alert type="info" :closable="false" show-icon class="tipAlert"
      title="这里只维护支付基础参数。商户私钥、APIv3 Key、证书等敏感材料不会被页面读取或回显，请按每个页签下方的提示放到 secret/pay/ 对应目录。" />

    <el-tabs v-model="activeTab" class="payTabs">
      <el-tab-pane label="支付宝" name="alipay">
        <div class="statusRow">
          <span class="label">当前状态</span>
          <el-tag :type="tagType(status.alipay)">{{ status.alipay?.label || '未检测' }}</el-tag>
          <span v-for="issue in status.alipay?.issues || []" :key="issue" class="issue">{{ issue }}</span>
        </div>

        <el-form label-width="130px" class="payForm">
          <el-form-item label="启用支付宝">
            <el-switch v-model="form.alipay.enable" />
          </el-form-item>
          <el-form-item label="签名模式">
            <el-radio-group v-model="form.alipay.signMode">
              <el-radio value="public_key">公钥模式</el-radio>
              <el-radio value="cert">证书模式</el-radio>
            </el-radio-group>
          </el-form-item>
          <el-form-item label="运行环境">
            <el-select v-model="form.alipay.env" style="width: 220px">
              <el-option label="正式环境" value="NORMAL" />
              <el-option label="沙箱环境" value="SANDBOX" />
            </el-select>
          </el-form-item>
          <el-form-item label="AppID">
            <el-input v-model="form.alipay.appId" maxlength="64" placeholder="支付宝开放平台应用 AppID" style="max-width: 440px" />
          </el-form-item>
          <el-form-item label="异步通知地址">
            <el-input :model-value="urls.alipayNotify" readonly style="max-width: 560px">
              <template #append><el-button @click="copy(urls.alipayNotify)">复制</el-button></template>
            </el-input>
          </el-form-item>
          <el-form-item label="同步返回地址">
            <el-input :model-value="urls.alipayReturn" readonly style="max-width: 560px">
              <template #append><el-button @click="copy(urls.alipayReturn)">复制</el-button></template>
            </el-input>
          </el-form-item>
          <el-form-item label="所需材料">
            <el-table :data="materialRows(status.alipay)" size="small" border style="max-width: 760px">
              <el-table-column prop="label" label="材料" width="180" />
              <el-table-column label="状态" width="120">
                <template #default="{ row }">
                  <el-tag :type="row.valid ? 'success' : 'warning'" size="small">{{ row.valid ? '已就绪' : '未就绪' }}</el-tag>
                </template>
              </el-table-column>
              <el-table-column label="是否当前模式需要" width="150">
                <template #default="{ row }">{{ row.used ? '需要' : '不需要' }}</template>
              </el-table-column>
              <el-table-column prop="path" label="文件位置" show-overflow-tooltip />
            </el-table>
          </el-form-item>
        </el-form>

        <el-alert type="warning" :closable="false" class="hintBox" title="材料放置说明">
          <ul>
            <li>公钥模式：需要 <code>merchantPrivateKey.pem</code>（商户私钥）和 <code>alipayPublicKey.pem</code>（支付宝公钥）。</li>
            <li>证书模式：需要 <code>merchantPrivateKey.pem</code>、<code>appPublicCert.crt</code>（商户公钥证书）、<code>alipayPublicCert.crt</code>（支付宝公钥证书）、<code>alipayRootCert.crt</code>（支付宝根证书）。</li>
            <li>证书和私钥从支付宝开放平台下载后，放到 <code>secret/pay/alipay/</code>，文件名保持一致，不要放入公开目录。</li>
          </ul>
        </el-alert>
      </el-tab-pane>

      <el-tab-pane label="微信支付" name="wechat">
        <div class="statusRow">
          <span class="label">当前状态</span>
          <el-tag :type="tagType(status.wechat)">{{ status.wechat?.label || '未检测' }}</el-tag>
          <span v-for="issue in status.wechat?.issues || []" :key="issue" class="issue">{{ issue }}</span>
        </div>

        <el-form label-width="150px" class="payForm">
          <el-form-item label="启用微信支付">
            <el-switch v-model="form.wechat.enable" />
          </el-form-item>
          <el-form-item label="AppID">
            <el-input v-model="form.wechat.appId" maxlength="96" placeholder="公众号 / 应用 AppID" style="max-width: 440px" />
          </el-form-item>
          <el-form-item label="商户号">
            <el-input v-model="form.wechat.mchId" maxlength="96" placeholder="微信支付商户号" style="max-width: 440px" />
          </el-form-item>
          <el-form-item label="商户证书序列号">
            <el-input v-model="form.wechat.mchSerialNo" maxlength="96" placeholder="商户 API 证书序列号" style="max-width: 440px" />
          </el-form-item>
          <el-form-item label="平台证书序列号">
            <el-input v-model="form.wechat.platformCertSerial" maxlength="96" placeholder="微信支付平台证书序列号" style="max-width: 440px" />
          </el-form-item>
          <el-form-item label="异步通知地址">
            <el-input :model-value="urls.wechatNotify" readonly style="max-width: 560px">
              <template #append><el-button @click="copy(urls.wechatNotify)">复制</el-button></template>
            </el-input>
          </el-form-item>
          <el-form-item label="所需材料">
            <el-table :data="materialRows(status.wechat)" size="small" border style="max-width: 760px">
              <el-table-column prop="label" label="材料" width="180" />
              <el-table-column label="状态" width="120">
                <template #default="{ row }">
                  <el-tag :type="row.valid ? 'success' : 'warning'" size="small">{{ row.valid ? '已就绪' : '未就绪' }}</el-tag>
                </template>
              </el-table-column>
              <el-table-column prop="path" label="文件位置" show-overflow-tooltip />
            </el-table>
          </el-form-item>
        </el-form>

        <el-alert type="warning" :closable="false" class="hintBox" title="材料放置说明">
          <ul>
            <li>需要 <code>apiV3Key.txt</code>（APIv3 密钥，32 位）、<code>merchantPrivateKey.crt</code>（商户私钥）、<code>wechatPublicCert.crt</code>（微信支付平台证书）。</li>
            <li>文件放到 <code>secret/pay/wechat/</code>，文件名保持一致，不要放入公开目录。</li>
            <li>当前微信支付使用生产环境 APIv3，不支持微信沙箱。</li>
          </ul>
        </el-alert>
      </el-tab-pane>
    </el-tabs>
  </el-card>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import tradeApi from '@/framework/api/admin/trade.js'

const activeTab = ref('alipay')
const saving = ref(false)
const status = ref({})
const urls = ref({})
const form = reactive({
  alipay: { enable: false, signMode: 'public_key', env: 'NORMAL', appId: '' },
  wechat: { enable: false, appId: '', mchId: '', mchSerialNo: '', platformCertSerial: '' }
})

const tagType = (item) => item?.state === 'enabled' ? 'success' : (item?.state === 'incomplete' ? 'danger' : 'info')
const materialRows = (item) => Object.values(item?.materials || {})

const applyResult = (data) => {
  const s = data?.settings || {}
  if (s.alipay) Object.assign(form.alipay, s.alipay)
  if (s.wechat) Object.assign(form.wechat, s.wechat)
  if (data?.status) status.value = data.status
}

const load = async () => {
  try {
    const data = await tradeApi.getPayConfig()
    applyResult(data)
    urls.value = data?.urls || {}
  } catch (e) {
    ElMessage.error(e?.message || '支付设置加载失败')
  }
}

const save = async () => {
  saving.value = true
  try {
    const data = await tradeApi.savePayConfig({ alipay: { ...form.alipay }, wechat: { ...form.wechat } })
    applyResult(data)
    ElMessage.success(data?.msg || '支付设置保存成功')
  } catch (e) {
    ElMessage.error(e?.message || '支付设置保存失败')
  } finally {
    saving.value = false
  }
}

const copy = async (text) => {
  if (!text) return
  try {
    await navigator.clipboard.writeText(text)
    ElMessage.success('已复制')
  } catch {
    ElMessage.warning('复制失败，请手动选择复制')
  }
}

onMounted(load)
</script>

<style scoped>
.paySettingCard { border-radius: 8px; }
.cardHead { display: flex; justify-content: space-between; align-items: center; }
.tipAlert { margin-bottom: 16px; }
.statusRow { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 18px; }
.statusRow .label { color: var(--el-text-color-secondary); font-size: 14px; }
.issue { color: var(--el-color-danger); font-size: 13px; }
.payForm { max-width: 920px; }
.hintBox { margin-top: 8px; }
.hintBox ul { margin: 6px 0 0; padding-left: 18px; line-height: 1.9; }
.hintBox code { padding: 1px 5px; border-radius: 3px; background: var(--el-fill-color); }
</style>