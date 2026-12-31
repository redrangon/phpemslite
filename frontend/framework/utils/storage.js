import {encrypt,decrypt} from "@/framework/security";

const storage = function(token)
{
	this.token = token;
	this.question = {};
	this.storage = window.localStorage;
	this.addItem = function(name,value){
		let tmp = {};
		this.question[name] = value;
		tmp[this.token] = this.question;
		this.storage.setItem('questions',encrypt(tmp))
	}
	this.getItem = function(){
		return this.question;
	}
	this.syncData = function(data){
		let tmp = {};
		tmp[this.token] = data;
		this.storage.setItem('questions',encrypt(tmp))
	}
	/*
	 * 待上传标记：本机副本里是否还含"服务端没收到的修改"。
	 * 只在答案变化时置真、服务端确认保存后置假；刷新恢复时据此决定用本地还是服务端，
	 * 否则换设备后旧答案会复活，把服务端已经清空的题又顶回去。
	 * 单独一个 key（CACHE_PENDING），不影响 'questions' 里答案的原有结构。
	 */
	this.PENDING = 'answer_pending';
	this.readPending = function(){
		let all;
		try{
			all = decrypt(this.storage.getItem(this.PENDING));
		}catch(e){
			all = {};
		}
		if(!all || typeof all !== 'object' || Array.isArray(all))return {};
		return all;
	}
	this.setPending = function(flag){
		const all = this.readPending();
		if(flag)all[this.token] = 1;
		else delete all[this.token];
		this.storage.setItem(this.PENDING,encrypt(all))
	}
	this.getPending = function(){
		const all = this.readPending();
		return !!all[this.token];
	}
	this.initData = function(){
		let data;
		try{
			data = decrypt(this.storage.getItem('questions'));
		}catch(e){
			data = {};
		}
		let tmp = {};
		for(let x in data)
		{
			if(x === this.token)this.question = data[x];
			else delete data[x];
		}
		tmp[this.token] = this.question;
		this.storage.setItem('questions',encrypt(tmp))
	}
	this.initData();
}
export default storage;