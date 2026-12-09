const storageKey = 'study-planner.tasks.v1';
let saved = [];
let initialStatus = '';
try {
  const value = JSON.parse(localStorage.getItem(storageKey) ?? '[]');
  if (Array.isArray(value)) saved = value;
} catch {
  initialStatus = 'Не удалось прочитать сохранённые задачи.';
}
Vue.createApp({
  data: () => ({ tasks: saved, title: '', due: '', filter: 'all', status: initialStatus }),
  computed: {
    visible() {
      return this.tasks.filter(task => this.filter === 'all' || task.done === (this.filter === 'done'));
    }
  },
  methods: {
    add() {
      if (!this.title) return;
      this.tasks.unshift({ id: crypto.randomUUID(), title: this.title, due: this.due, done: false });
      if (this.filter === 'done') this.filter = 'all';
      this.title = '';
      this.due = '';
      this.save('Задача добавлена.');
    },
    changed(task) {
      this.save(task.done ? 'Задача выполнена.' : 'Задача снова активна.');
    },
    remove(task) {
      this.tasks = this.tasks.filter(item => item.id !== task.id);
      this.save('Задача удалена.');
    },
    save(message) {
      try {
        localStorage.setItem(storageKey, JSON.stringify(this.tasks));
        this.status = message;
      } catch {
        this.status = 'Не удалось сохранить изменения в браузере.';
      }
    }
  }
}).mount('#app');
