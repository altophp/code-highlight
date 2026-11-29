package example

data class User(val name: String, val active: Boolean = true)

fun greet(users: List<User>): List<String> =
    users.filter { it.active }
        .map { user -> "Hello, ${user.name}!" }

fun main() {
    val users = listOf(User("Ada"), User("Grace", active = false))
    greet(users).forEach(::println)
}
