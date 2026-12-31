import {defineStore} from 'pinia';
import api from '@/framework/api';
import {decrypt, encrypt} from "@/framework/security";

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: decrypt(localStorage.getItem('user'),true) || {},
        basic:decrypt(localStorage.getItem('basic'),true) || {},
        token: localStorage.getItem('token') || ''
    }),

    actions: {
        getCurrentUser: async function () {
            try{
                this.user = await api.userApi.getCurrentUser();
            }catch (e){
                this.user = null;
            }
            finally {
                localStorage.setItem('user', encrypt(this.user,true));
            }
        },
        clearUser: function () {
            this.user = null;
            localStorage.removeItem('user');
        },
        /**
         * 清掉登录票据。
         * 会话失效（401）时和 clearUser 一起调用：只清 user 不清 token，
         * 下次请求还会带着废 token 再吃一次 401；而 isLoggedIn 依据 user 判断，
         * 两者不同步就会出现「已跳登录页但顶部还显示用户名」。
         */
        clearToken: function () {
            this.token = '';
            localStorage.removeItem('token');
        },
        setBasic: async function () {
            try{
                this.basic = await api.examApi.getExamBasic();
            }catch (e){
                this.basic = null;
            }
            finally {
                localStorage.setItem('basic', encrypt(this.basic,true));
            }
        },
        updateToken(newToken) {
            if (newToken && newToken !== this.token) {
                this.token = newToken;
                localStorage.setItem('token', newToken);
            }
        },
    },

    getters: {
        isLoggedIn: (state) => {
            return !!state.user?.username;
        },
        userInfo: (state) => state.user,
        isMaster:(state) => state.user?.isadmin === 1
    }
});
